<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // ✅ Auto scan: jalan jam 18:00 setiap hari
        //$schedule->command('auto-scan:run')
        //         ->dailyAt('21:48')
        //         ->withoutOverlapping()
        //         ->runInBackground()
        //         ->appendOutputTo(storage_path('logs/auto-scan.log'));

        // ✅ Test scheduler (hapus/komen kalau sudah tidak perlu)
        // $schedule->call(function () {
        //     file_put_contents(
        //         storage_path('logs/schedule-test.log'),
        //         "Scheduler berjalan pada: " . now() . "\n",
        //         FILE_APPEND
        //     );
        // })->everyMinute();
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
