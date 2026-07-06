<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ScanTargetSeeder::class,
            // UptimeCheckSeeder::class,
            // ZapScanRunSeeder::class,
            // ZapAlertSeeder::class,
            // NotificationLogSeeder::class,
        ]);
    }
}