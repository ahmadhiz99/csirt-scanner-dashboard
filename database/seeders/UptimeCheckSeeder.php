<?php

namespace Database\Seeders;

use App\Models\ScanTarget;
use App\Models\UptimeCheck;
use Illuminate\Database\Seeder;

class UptimeCheckSeeder extends Seeder
{
    public function run(): void
    {
        $targets = ScanTarget::all();
        $totalCreated = 0;

        foreach ($targets as $target) {
            // 30 hari ke belakang, 8 kali check per hari (setiap 3 jam)
            for ($day = 0; $day < 30; $day++) {
                for ($hour = 0; $hour < 24; $hour += 3) {
                    $isError = $this->shouldError($target, $day);
                    $httpStatus = $isError ? $this->randomErrorStatus() : 200;
                    
                    UptimeCheck::create([
                        'target_id' => $target->id,
                        'checked_at' => now()->subDays($day)->setTime($hour, rand(0, 59), rand(0, 59)),
                        'http_status' => $httpStatus,
                        'response_time_ms' => $isError ? null : rand(80, 2500),
                        'content_hash' => $isError ? null : md5(uniqid()),
                        'content_hash_changed' => !$isError && rand(1, 50) === 1,
                        'suspicious_keyword_found' => !$isError && rand(1, 100) === 1 ? 'phishing,login' : null,
                        'is_error' => $isError,
                    ]);
                    $totalCreated++;
                }
            }
        }

        $this->command->info("✅ {$totalCreated} uptime checks berhasil dibuat!");
    }

    private function shouldError($target, $day): bool
    {
        // Domain tertentu lebih sering error
        $name = $target->name;
        $baseChance = 5; // 5% chance default
        
        if (str_contains($name, 'Dinas Pendidikan')) $baseChance = 15;
        if (str_contains($name, 'Dinas Sosial')) $baseChance = 12;
        if (str_contains($name, 'Dinas Pertanian')) $baseChance = 10;
        if (str_contains($name, 'Inspektorat')) $baseChance = 3;
        if (str_contains($name, 'Portal Utama')) $baseChance = 2;
        
        // Weekend lebih sering error
        $date = now()->subDays($day);
        if ($date->isWeekend()) $baseChance += 5;
        
        return rand(1, 100) <= $baseChance;
    }

    private function randomErrorStatus(): int
    {
        $errors = [500, 502, 503, 504, 403, 404, 0]; // 0 = timeout
        return $errors[array_rand($errors)];
    }
}