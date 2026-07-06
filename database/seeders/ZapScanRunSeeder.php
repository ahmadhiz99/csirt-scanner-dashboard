<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use App\Models\ZapScanRun;
use Illuminate\Database\Seeder;

class ZapScanRunSeeder extends Seeder
{
    public function run(): void
    {
        $targets = ScanTarget::all();
        $totalCreated = 0;

        foreach ($targets as $target) {
            // 15 scan per target dalam 30 hari terakhir
            for ($i = 0; $i < 15; $i++) {
                $startedAt = now()->subDays(rand(0, 29))->setTime(rand(8, 17), rand(0, 59));
                $durationMinutes = rand(10, 90);
                $isCompleted = rand(1, 10) > 1; // 90% berhasil
                
                $highCount = rand(0, 6);
                $mediumCount = rand(0, 12);
                $lowCount = rand(0, 20);
                $infoCount = rand(0, 10);

                ZapScanRun::create([
                    'target_id' => $target->id,
                    'started_at' => $startedAt,
                    'finished_at' => $isCompleted ? (clone $startedAt)->addMinutes($durationMinutes) : null,
                    'status' => $isCompleted ? 'completed' : (rand(0, 1) ? 'failed' : 'timeout'),
                    'scan_type' => rand(0, 3) > 0 ? 'baseline' : 'active',
                    'total_alerts' => $highCount + $mediumCount + $lowCount + $infoCount,
                    'high_count' => $highCount,
                    'medium_count' => $mediumCount,
                    'low_count' => $lowCount,
                    'info_count' => $infoCount,
                    'error_message' => $isCompleted ? null : 'Connection timeout or scan engine error',
                ]);
                $totalCreated++;
            }
        }

        $this->command->info("✅ {$totalCreated} scan runs berhasil dibuat!");
    }
}