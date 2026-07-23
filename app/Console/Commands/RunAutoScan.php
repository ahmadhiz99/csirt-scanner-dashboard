<?php

namespace App\Console\Commands;

use App\Models\AutoScanConfig;
use App\Models\AutoScanLog;
use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\ZapScanRun;
use Illuminate\Console\Command;

class RunAutoScan extends Command
{
    protected $signature = 'auto-scan:run';
    protected $description = 'Jalankan auto scan harian';

    public function handle(): void
    {
        $config = AutoScanConfig::first();
        
        if (!$config || !$config->is_enabled) {
            $this->info('❌ Auto Scan tidak aktif');
            return;
        }

        $targetIds = $config->selected_targets ?? [];
        if (empty($targetIds)) {
            $this->warn('⚠️ Tidak ada target yang dipilih');
            return;
        }

        $targets = ScanTarget::whereIn('id', $targetIds)->where('is_active', true)->get();
        
        if ($targets->isEmpty()) {
            $this->warn('⚠️ Tidak ada target aktif');
            return;
        }

         // ✅ Siapkan Telegram service kalau enabled
        $telegram = null;
        if ($config->telegram_enabled && $config->telegram_bot_token && $config->telegram_chat_id) {
            $telegram = new \App\Services\TelegramService($config->telegram_bot_token, $config->telegram_chat_id);
        }

        $this->info("🚀 Memulai Auto Scan untuk {$targets->count()} website...");
        $this->newLine();

        // ✅ Panggil ZAP Service
        $zapService = app(\App\Services\ZapService::class);
        $disableResult = $zapService->disableClientSideScanners();
        if ($disableResult['success']) {
            $this->info('✅ Plugin DOM XSS (40026) dimatikan');
        }
        $confidenceMap = ['Low'=>'Low', 'Medium'=>'Medium', 'High'=>'High', 'Confirmed'=>'Confirmed'];

         // ✅ Rekap untuk notifikasi ringkasan akhir
        $summary = [];


        foreach ($targets as $target) {
            $this->line("  → Memindai: {$target->name} ({$target->url})");
            // $disableResult = $zapService->disableClientSideScanners();
            // if ($disableResult['success']) {
            //     $this->info('✅ Plugin DOM XSS (40026) dimatikan — browser tidak akan dicoba dibuka lagi');
            // }

            // Buat scan run
            $scanRun = ZapScanRun::create([
                'target_id' => $target->id,
                'started_at' => now(),
                'status' => 'running',
                'scan_type' => 'active',
                'total_alerts' => 0,
                'high_count' => 0,
                'medium_count' => 0,
                'low_count' => 0,
                'info_count' => 0,
                'progress_percent' => 0,
                'current_task' => 'Memulai auto scan...',
            ]);

            // Buat log auto scan
            $log = AutoScanLog::create([
                'target_id' => $target->id,
                'scan_run_id' => $scanRun->id,
                'status' => 'running',
                'total_alerts' => 0,
                'high_count' => 0,
                'medium_count' => 0,
                'low_count' => 0,
            ]);

            try {
                // ===== STEP 1: CEK KONEKSI =====
                $this->line("    └─ Progress: 5% - Cek koneksi ZAP...");
                $scanRun->update(['progress_percent' => 5, 'current_task' => 'Cek koneksi ZAP...']);

                $connection = $zapService->checkConnection();
                if (!$connection['success']) {
                    throw new \Exception('Koneksi ZAP gagal: ' . ($connection['error'] ?? ''));
                }

                // ===== STEP 2: SPIDER SCAN =====
                $this->line("    └─ Progress: 20% - Spider scan...");
                $scanRun->update(['progress_percent' => 20, 'current_task' => 'Spider scan...']);

                $spiderResult = $zapService->spider($target->url);
                if (!$spiderResult['success']) {
                    $err = $spiderResult['error'] ?? '';
                    if (str_contains($err, 'not found') || str_contains($err, 'DNS')) {
                        throw new \Exception("Domain {$target->url} tidak ditemukan.");
                    } elseif (str_contains($err, 'timeout')) {
                        throw new \Exception("Koneksi timeout ke {$target->url}.");
                    } else {
                        throw new \Exception("Spider gagal: " . substr($err, 0, 100));
                    }
                }

                // ===== STEP 3: ACTIVE SCAN =====
                $this->line("    └─ Progress: 50% - Active scan...");
                $scanRun->update(['progress_percent' => 50, 'current_task' => 'Active scan...']);

                $activeResult = $zapService->activeScan($target->url);
                if (!$activeResult['success']) {
                    $err = $activeResult['error'] ?? '';
                    throw new \Exception("Active scan gagal: " . substr($err, 0, 100));
                }

                // ===== STEP 4: AMBIL ALERTS =====
                $this->line("    └─ Progress: 80% - Mengambil hasil scan...");
                $scanRun->update(['progress_percent' => 80, 'current_task' => 'Mengambil hasil...']);

                $alertsResult = $zapService->getAlerts($target->url);
                if (!$alertsResult['success']) {
                    throw new \Exception('Gagal ambil hasil: ' . $alertsResult['error']);
                }

                // ===== STEP 5: SIMPAN ALERTS =====
                $alerts = $alertsResult['alerts'];
                $highCount = 0;
                $mediumCount = 0;
                $lowCount = 0;
                $infoCount = 0;

                foreach ($alerts as $alert) {
                    $risk = $alert['risk'] ?? 'Informational';
                    
                    match ($risk) {
                        'High' => $highCount++,
                        'Medium' => $mediumCount++,
                        'Low' => $lowCount++,
                        default => $infoCount++,
                    };

                    $confidenceStr = $confidenceMap[$alert['confidence'] ?? 'Medium'] ?? 'Medium';

                    ZapAlert::create([
                        'target_id' => $target->id,
                        'scan_run_id' => $scanRun->id,
                        'alert_name' => $alert['name'] ?? 'Unknown',
                        'risk_level' => $risk,
                        'confidence' => $confidenceStr,
                        'affected_url' => $alert['url'] ?? $target->url,
                        'description' => substr($alert['description'] ?? '', 0, 500),
                        'solution' => substr($alert['solution'] ?? '', 0, 500),
                        'parameter' => $alert['param'] ?? '',
                        'evidence' => substr($alert['evidence'] ?? '', 0, 500),
                        'cwe_id' => $alert['cweid'] ?? '',
                        'wasc_id' => $alert['wascid'] ?? '',
                        'reference' => substr($alert['reference'] ?? '', 0, 500),
                        'is_new' => true,
                        'status' => 'open',
                    ]);
                }

                // ===== STEP 6: SELESAI =====
                $this->line("    └─ ✅ Selesai! Ditemukan " . count($alerts) . " alert");
                
                $scanRun->update([
                    'status' => 'completed',
                    'finished_at' => now(),
                    'progress_percent' => 100,
                    'current_task' => '✅ Auto scan selesai',
                    'total_alerts' => count($alerts),
                    'high_count' => $highCount,
                    'medium_count' => $mediumCount,
                    'low_count' => $lowCount,
                    'info_count' => $infoCount,
                ]);

                $log->update([
                    'status' => 'completed',
                    'total_alerts' => count($alerts),
                    'high_count' => $highCount,
                    'medium_count' => $mediumCount,
                    'low_count' => $lowCount,
                ]);

                // For Telegram summary notification
                $summary[] = [
                    'name' => $target->name,
                    'status' => 'completed',
                    'high' => $highCount,
                    'medium' => $mediumCount,
                    'low' => $lowCount,
                ];

                // ✅ Kirim alert langsung kalau ada High/Medium — jangan tunggu ringkasan akhir
                if ($telegram && ($highCount > 0 || $mediumCount > 0 || $lowCount > 0)) {
                    $telegram->sendMessage(
                        "⚠️ <b>Temuan Baru — {$target->name}</b>\n" .
                        "🔗 {$target->url}\n\n" .
                        "🔴 High: {$highCount}\n" .
                        "🟠 Medium: {$mediumCount}\n" .
                        "🔵 Low: {$lowCount}\n\n" .
                        "Cek detail di dashboard CSIRT-BATARA."
                    );
                }

            } catch (\Exception $e) {
                $errorMsg = substr($e->getMessage(), 0, 200);
                $this->error("    └─ ❌ Gagal: " . $errorMsg);
                
                $scanRun->update([
                    'status' => 'failed',
                    'finished_at' => now(),
                    'error_message' => $errorMsg,
                    'current_task' => '❌ ' . substr($e->getMessage(), 0, 100),
                ]);

                $log->update([
                    'status' => 'failed',
                    'error_message' => $errorMsg,
                ]);

                $summary[] = ['name' => $target->name, 'status' => 'failed', 'error' => $errorMsg];

            } finally {
                // ✅ Selalu jalan, baik scan sukses maupun gagal/exception
                $zapService->forceKillBrowserProcesses();
                $this->line("    └─ 🧹 Browser processes dibersihkan");
            }

            $this->newLine();
        }

        $this->info("✅ Auto Scan selesai untuk semua website!");
         // ✅ Kirim ringkasan akhir ke Telegram
        if ($telegram) {
            $text = "📋 <b>Ringkasan Auto Scan CSIRT-BATARA</b>\n";
            $text .= now()->format('d M Y H:i') . "\n\n";
            foreach ($summary as $s) {
                if ($s['status'] === 'completed') {
                    $icon = $s['high'] > 0 ? '🔴' : ($s['medium'] > 0 ? '🟠' : '🟢');
                    $text .= "{$icon} {$s['name']}: H-{$s['high']}|M-{$s['medium']}|L-{$s['low']}\n";
                } else {
                    $text .= "⚫ {$s['name']}: GAGAL\n";
                }
            }
            $telegram->sendMessage($text);
        }

    }
}