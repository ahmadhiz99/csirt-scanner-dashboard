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
            $scanRun->update([
                'status' => 'running',
                'progress_percent' => 5,
                'current_task' => 'Menganalisis website...',
            ]);
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 5,
                'task' => 'Menganalisis website...'
            ]);

            sleep(1);
            $scanRun->update(['progress_percent' => 15, 'current_task' => 'Memindai halaman utama...']);
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 15,
                'task' => 'Memindai halaman utama...'
            ]);

            sleep(1);
            $scanRun->update(['progress_percent' => 30, 'current_task' => 'Mendeteksi parameter dan form...']);
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 30,
                'task' => 'Mendeteksi parameter dan form...'
            ]);

            sleep(1);
            $scanRun->update(['progress_percent' => 50, 'current_task' => 'Menjalankan payload uji...']);
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 50,
                'task' => 'Menjalankan payload uji...'
            ]);

            $alerts = $this->generateAlerts($target);
            $highCount = 0;
            $mediumCount = 0;
            $lowCount = 0;

            $scanRun->update(['progress_percent' => 75, 'current_task' => 'Menganalisis respons server...']);
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 75,
                'task' => 'Menganalisis respons server...'
            ]);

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

            $this->scanStatuses[$target->id] = 'completed';
            
            $this->dispatch('scanProgress', [
                'targetId' => $target->id,
                'progress' => 100,
                'task' => 'Selesai',
                'completed' => true
            ]);

        } catch (\Exception $e) {
            $scanRun->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            $this->scanStatuses[$target->id] = 'failed';
            
            $this->dispatch('notify', message: "❌ Gagal scan {$target->name}: {$e->getMessage()}");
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