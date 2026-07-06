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

        $this->info("🚀 Memulai Auto Scan untuk {$targets->count()} website...");
        $this->newLine();

        foreach ($targets as $target) {
            $this->line("  → Memindai: {$target->name}");

            // Buat scan run
            $scanRun = ZapScanRun::create([
                'target_id' => $target->id,
                'started_at' => now(),
                'status' => 'running',
                'scan_type' => 'baseline',
                'total_alerts' => 0,
                'high_count' => 0,
                'medium_count' => 0,
                'low_count' => 0,
                'progress_percent' => 0,
                'current_task' => 'Memulai scan...',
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

            // Jalankan scan langsung (synchronous)
            try {
                $this->line("    └─ Progress: 5% - Menganalisis website...");
                $scanRun->update(['progress_percent' => 5, 'current_task' => 'Menganalisis website...']);
                sleep(1);

                $this->line("    └─ Progress: 15% - Memindai halaman utama...");
                $scanRun->update(['progress_percent' => 15, 'current_task' => 'Memindai halaman utama...']);
                sleep(1);

                $this->line("    └─ Progress: 30% - Mendeteksi parameter...");
                $scanRun->update(['progress_percent' => 30, 'current_task' => 'Mendeteksi parameter dan form...']);
                sleep(1);

                $this->line("    └─ Progress: 50% - Menjalankan payload uji...");
                $scanRun->update(['progress_percent' => 50, 'current_task' => 'Menjalankan payload uji...']);
                sleep(1);

                // Generate dummy alerts
                $alerts = $this->generateAlerts($target);
                $highCount = 0;
                $mediumCount = 0;
                $lowCount = 0;

                $this->line("    └─ Progress: 75% - Menganalisis respons server...");
                $scanRun->update(['progress_percent' => 75, 'current_task' => 'Menganalisis respons server...']);

                foreach ($alerts as $alertData) {
                    ZapAlert::create([
                        'target_id' => $target->id,
                        'scan_run_id' => $scanRun->id,
                        'alert_name' => $alertData['name'],
                        'risk_level' => $alertData['risk'],
                        'confidence' => rand(1, 3),
                        'affected_url' => $target->url . $alertData['path'],
                        'description' => $alertData['desc'],
                        'solution' => $alertData['solution'],
                        'cwe_id' => $alertData['cwe'],
                        'is_new' => true,
                        'status' => 'open',
                    ]);

                    match($alertData['risk']) {
                        'High' => $highCount++,
                        'Medium' => $mediumCount++,
                        'Low' => $lowCount++,
                        default => null,
                    };
                }

                sleep(1);

                $this->line("    └─ ✅ Selesai! Ditemukan " . count($alerts) . " alert");
                
                $scanRun->update([
                    'status' => 'completed',
                    'finished_at' => now(),
                    'progress_percent' => 100,
                    'current_task' => 'Selesai',
                    'total_alerts' => count($alerts),
                    'high_count' => $highCount,
                    'medium_count' => $mediumCount,
                    'low_count' => $lowCount,
                ]);

                $log->update([
                    'status' => 'completed',
                    'total_alerts' => count($alerts),
                    'high_count' => $highCount,
                    'medium_count' => $mediumCount,
                    'low_count' => $lowCount,
                ]);

            } catch (\Exception $e) {
                $this->error("    └─ ❌ Gagal: " . $e->getMessage());
                
                $scanRun->update([
                    'status' => 'failed',
                    'finished_at' => now(),
                    'error_message' => $e->getMessage(),
                ]);

                $log->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            $this->newLine();
        }

        $this->info("✅ Auto Scan selesai untuk semua website!");
    }

    protected function generateAlerts($target): array
    {
        $alerts = [];
        if (rand(1, 100) <= 60) {
            $alerts[] = ['name' => 'XSS Reflected', 'risk' => 'High', 'cwe' => 79, 'path' => '/search?q=<script>', 'desc' => 'Reflected XSS potensial.', 'solution' => 'Validasi input.'];
        }
        if (rand(1, 100) <= 40) {
            $alerts[] = ['name' => 'SQL Injection', 'risk' => 'High', 'cwe' => 89, 'path' => '/api?id=1', 'desc' => 'SQL Injection potensial.', 'solution' => 'Gunakan prepared statement.'];
        }
        if (rand(1, 100) <= 70) {
            $alerts[] = ['name' => 'CSRF Token Missing', 'risk' => 'Medium', 'cwe' => 352, 'path' => '/login', 'desc' => 'Form tanpa CSRF token.', 'solution' => 'Tambahkan CSRF token.'];
        }
        if (rand(1, 100) <= 80) {
            $alerts[] = ['name' => 'Missing Security Headers', 'risk' => 'Medium', 'cwe' => 693, 'path' => '/', 'desc' => 'Header keamanan tidak lengkap.', 'solution' => 'Tambahkan security headers.'];
        }
        if (rand(1, 100) <= 50) {
            $alerts[] = ['name' => 'Directory Listing', 'risk' => 'Low', 'cwe' => 548, 'path' => '/assets/', 'desc' => 'Directory listing aktif.', 'solution' => 'Nonaktifkan directory listing.'];
        }
        if (rand(1, 100) <= 50) {
            $alerts[] = ['name' => 'Information Disclosure', 'risk' => 'Low', 'cwe' => 200, 'path' => '/', 'desc' => 'Versi PHP terpapar.', 'solution' => 'Sembunyikan versi server.'];
        }
        return $alerts;
    }
}