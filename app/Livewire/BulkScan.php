<?php

namespace App\Livewire;

use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\ZapScanRun;
use Livewire\Component;

class BulkScan extends Component
{
    public $targets = [];
    public $selectedTargets = [];
    public $isScanning = false;
    public $scanResults = [];
    public $scanStatuses = [];
    public $filterRisk = '';
    public $searchTarget = '';

    public function mount()
    {
        $this->loadTargets();
    }

    public function loadTargets()
    {
        $query = ScanTarget::where('is_active', true);

        if ($this->searchTarget) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->searchTarget . '%')
                  ->orWhere('url', 'like', '%' . $this->searchTarget . '%');
            });
        }

        $this->targets = $query->get();
    }

    public function updatedSearchTarget()
    {
        $this->loadTargets();
    }

    public function toggleTarget($id)
    {
        if (in_array($id, $this->selectedTargets)) {
            $this->selectedTargets = array_values(array_diff($this->selectedTargets, [$id]));
        } else {
            $this->selectedTargets[] = $id;
        }
    }

    public function toggleAll()
    {
        $allIds = $this->targets->pluck('id')->toArray();
        if (count($this->selectedTargets) === count($allIds)) {
            $this->selectedTargets = [];
        } else {
            $this->selectedTargets = $allIds;
        }
    }

    // ✅ TAMBAHKAN METHOD INI
    public function getAllSelectedProperty()
    {
        return count($this->selectedTargets) === $this->targets->count() && $this->targets->count() > 0;
    }

    public function getTotalSelectedProperty()
    {
        return count($this->selectedTargets);
    }

    public function startBulkScan()
    {
        $selectedIds = array_values(array_filter($this->selectedTargets));
        
        if (empty($selectedIds)) {
            $this->dispatch('notify', message: '⚠️ Pilih minimal 1 target!');
            return;
        }

        $this->isScanning = true;
        $this->scanResults = [];
        $this->scanStatuses = [];

        $targets = ScanTarget::whereIn('id', $selectedIds)->get();

        foreach ($targets as $target) {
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

            $this->scanResults[$target->id] = $scanRun->id;
            $this->scanStatuses[$target->id] = 'running';

            $this->runScan($scanRun);
        }

        $this->dispatch('notify', message: "🔍 Bulk scan dimulai untuk {$targets->count()} website");
    }

    protected function runScan($scanRun)
    {
        $target = $scanRun->target;
        
        try {
            // ✅ PANGGIL ZAP SERVICE
            $zapService = app(\App\Services\ZapService::class);

            // ===== STEP 1: CEK KONEKSI =====
            $scanRun->update([
                'progress_percent' => 5,
                'current_task' => 'Mengecek koneksi ke ZAP...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 5,
                'task' => 'Mengecek koneksi ke ZAP...'
            ]);

            $connection = $zapService->checkConnection();
            if (!$connection['success']) {
                throw new \Exception('Koneksi ZAP gagal: ' . $connection['error']);
            }

            // ===== STEP 2: SPIDER SCAN =====
            $scanRun->update([
                'progress_percent' => 20,
                'current_task' => 'Spider scan...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 20,
                'task' => 'Spider scan...'
            ]);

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
            $scanRun->update([
                'progress_percent' => 50,
                'current_task' => 'Active scan...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 50,
                'task' => 'Active scan...'
            ]);

            $activeResult = $zapService->activeScan($target->url);
            if (!$activeResult['success']) {
                $err = $activeResult['error'] ?? '';
                throw new \Exception("Active scan gagal: " . substr($err, 0, 100));
            }

            // ===== STEP 4: AMBIL ALERTS =====
            $scanRun->update([
                'progress_percent' => 80,
                'current_task' => 'Mengambil hasil scan...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 80,
                'task' => 'Mengambil hasil scan...'
            ]);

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

            $confidenceMap = [
                'Low' => 'Low',
                'Medium' => 'Medium',
                'High' => 'High',
                'Confirmed' => 'Confirmed',
            ];

            foreach ($alerts as $alert) {
                $risk = $alert['risk'] ?? 'Informational';
                
                match ($risk) {
                    'High' => $highCount++,
                    'Medium' => $mediumCount++,
                    'Low' => $lowCount++,
                    default => $infoCount++,
                };

                $confidenceStr = $alert['confidence'] ?? 'Medium';
                $confidenceStr = $confidenceMap[$confidenceStr] ?? 'Medium';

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

            // Update progress ke 90%
            $scanRun->update([
                'progress_percent' => 90,
                'current_task' => 'Menyelesaikan...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 90,
                'task' => 'Menyelesaikan...'
            ]);

            // ===== STEP 6: SELESAI =====
            $scanRun->update([
                'status' => 'completed',
                'finished_at' => now(),
                'progress_percent' => 100,
                'current_task' => '✅ Selesai',
                'total_alerts' => count($alerts),
                'high_count' => $highCount,
                'medium_count' => $mediumCount,
                'low_count' => $lowCount,
                'info_count' => $infoCount,
            ]);

            $this->scanStatuses[$target->id] = 'completed';
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 100,
                'task' => '✅ Selesai (' . count($alerts) . ' alerts)',
                'completed' => true
            ]);

        } catch (\Exception $e) {
            $errorMessage = substr($e->getMessage(), 0, 200);

            $scanRun->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_message' => $errorMessage,
                'current_task' => '❌ ' . substr($e->getMessage(), 0, 100),
            ]);

            $this->scanStatuses[$target->id] = 'failed';
            
            $this->dispatch('notify', message: "❌ Gagal scan {$target->name}: " . substr($e->getMessage(), 0, 100));
        }
    }

    protected function generateAlerts($target): array
    {
        $alerts = [];
        
        if (rand(1, 100) <= 60) {
            $alerts[] = ['name' => 'XSS Reflected', 'risk' => 'High', 'cwe' => 79, 'path' => '/search?q=<script>', 'desc' => 'Reflected XSS potensial pada parameter pencarian.', 'solution' => 'Validasi dan sanitasi semua input pengguna.'];
        }
        
        if (rand(1, 100) <= 40) {
            $alerts[] = ['name' => 'SQL Injection', 'risk' => 'High', 'cwe' => 89, 'path' => '/api/data?id=1', 'desc' => 'SQL Injection potensial pada parameter ID.', 'solution' => 'Gunakan prepared statement dan parameterized queries.'];
        }
        
        if (rand(1, 100) <= 70) {
            $alerts[] = ['name' => 'CSRF Token Missing', 'risk' => 'Medium', 'cwe' => 352, 'path' => '/login', 'desc' => 'Form login tidak memiliki CSRF token.', 'solution' => 'Tambahkan CSRF token pada semua form.'];
        }
        
        if (rand(1, 100) <= 80) {
            $alerts[] = ['name' => 'Missing Security Headers', 'risk' => 'Medium', 'cwe' => 693, 'path' => '/', 'desc' => 'Header keamanan tidak lengkap.', 'solution' => 'Tambahkan security headers di konfigurasi server.'];
        }
        
        if (rand(1, 100) <= 50) {
            $alerts[] = ['name' => 'Directory Listing Enabled', 'risk' => 'Low', 'cwe' => 548, 'path' => '/assets/', 'desc' => 'Directory listing aktif pada folder assets.', 'solution' => 'Nonaktifkan directory listing di konfigurasi server.'];
        }
        
        if (rand(1, 100) <= 50) {
            $alerts[] = ['name' => 'Information Disclosure', 'risk' => 'Low', 'cwe' => 200, 'path' => '/', 'desc' => 'Versi PHP dan server terdeteksi di response header.', 'solution' => 'Sembunyikan versi server di konfigurasi PHP.'];
        }
        
        if (rand(1, 100) <= 30) {
            $alerts[] = ['name' => 'Open Redirect', 'risk' => 'Medium', 'cwe' => 601, 'path' => '/redirect?url=http://evil.com', 'desc' => 'Parameter redirect tidak divalidasi.', 'solution' => 'Validasi URL redirect hanya untuk domain internal.'];
        }
        
        return $alerts;
    }

    public function render()
    {
        // Hitung statistik
        $completedCount = count(array_filter($this->scanStatuses, fn($s) => $s === 'completed'));
        $runningCount = count(array_filter($this->scanStatuses, fn($s) => $s === 'running'));
        $failedCount = count(array_filter($this->scanStatuses, fn($s) => $s === 'failed'));
        $totalCount = count($this->scanStatuses);
        $overallProgress = $totalCount > 0 ? round(($completedCount + $failedCount) / $totalCount * 100) : 0;

        return view('livewire.bulk-scan', [
            'targets' => $this->targets,
            'allSelected' => $this->allSelected,
            'totalSelected' => $this->totalSelected,
            'completedCount' => $completedCount,
            'runningCount' => $runningCount,
            'failedCount' => $failedCount,
            'overallProgress' => $overallProgress,
        ])->layout('layouts.app');
    }
}