<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function ($schedule) {
        // Auto Scan - cek setiap menit apakah waktunya
        $schedule->call(function () {
            $config = \App\Models\AutoScanConfig::first();
            
            if (!$config || !$config->is_enabled) {
                return;
            }

            $now = now()->format('H:i');
            $scheduleTime = substr($config->schedule_time, 0, 5);

            if ($now === $scheduleTime) {
                \Artisan::call('auto-scan:run');
            }
        })->everyMinute()->name('dynamic-auto-scan')->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
