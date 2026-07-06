<?php

namespace App\Jobs;

use App\Models\ZapScanRun;
use App\Models\ZapAlert;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class SimulateScanProgress implements ShouldQueue
{
    use Dispatchable, Queueable;

    protected $scanRun;

    public function __construct(ZapScanRun $scanRun)
    {
        $this->scanRun = $scanRun;
    }

    public function handle(): void
    {
        $scanRun = $this->scanRun;
        $target = $scanRun->target;
        
        // Update status menjadi running
        $scanRun->update([
            'status' => 'running',
            'current_task' => 'Menganalisis struktur website...',
        ]);

        // Simulasi progress 10%-90%
        for ($progress = 10; $progress <= 90; $progress += 10) {
            sleep(3); // Tunggu 3 detik per step
            
            $task = match(true) {
                $progress <= 20 => 'Memindai halaman utama...',
                $progress <= 40 => 'Mendeteksi parameter dan form...',
                $progress <= 60 => 'Menjalankan serangan uji...',
                $progress <= 80 => 'Menganalisis respons...',
                default => 'Menggenerasi laporan...',
            };

            $scanRun->update([
                'progress_percent' => $progress,
                'current_task' => $task,
                'high_count' => rand(0, 2),
                'medium_count' => rand(0, 5),
                'low_count' => rand(0, 8),
                'total_alerts' => $scanRun->high_count + $scanRun->medium_count + $scanRun->low_count,
            ]);

            // Buat beberapa alert
            if ($progress % 20 === 0) {
                $this->generateDummyAlerts($scanRun, $target);
            }
        }

        // Selesai
        $scanRun->update([
            'status' => 'completed',
            'finished_at' => now(),
            'progress_percent' => 100,
            'current_task' => 'Scan selesai',
            'total_alerts' => $scanRun->alerts()->count(),
            'high_count' => $scanRun->alerts()->where('risk_level', 'High')->count(),
            'medium_count' => $scanRun->alerts()->where('risk_level', 'Medium')->count(),
            'low_count' => $scanRun->alerts()->where('risk_level', 'Low')->count(),
        ]);
    }

    protected function generateDummyAlerts($scanRun, $target)
    {
        $alerts = [
            ['name' => 'XSS Reflected', 'risk' => 'High', 'cwe' => 79],
            ['name' => 'SQL Injection', 'risk' => 'High', 'cwe' => 89],
            ['name' => 'CSRF Missing Token', 'risk' => 'Medium', 'cwe' => 352],
            ['name' => 'Missing Security Headers', 'risk' => 'Medium', 'cwe' => 693],
            ['name' => 'Directory Listing', 'risk' => 'Low', 'cwe' => 548],
            ['name' => 'SSL Certificate Info', 'risk' => 'Low', 'cwe' => 298],
        ];

        foreach ($alerts as $alertData) {
            if (rand(1, 3) === 1) { // 33% chance
                ZapAlert::create([
                    'target_id' => $target->id,
                    'scan_run_id' => $scanRun->id,
                    'alert_name' => $alertData['name'],
                    'risk_level' => $alertData['risk'],
                    'confidence' => rand(1, 3),
                    'affected_url' => $target->url . '/page' . rand(1, 10) . '.php',
                    'description' => "Contoh deskripsi untuk {$alertData['name']}",
                    'solution' => "Lakukan perbaikan sesuai panduan keamanan.",
                    'cwe_id' => $alertData['cwe'],
                    'is_new' => true,
                    'status' => 'open',
                ]);
            }
        }
    }
}