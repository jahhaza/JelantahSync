<?php

use App\Jobs\DetectOfflineDevices;
use App\Jobs\RefreshPredictions;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'device.auth' => \App\Http\Middleware\AuthenticateDevice::class,
        ]);

        // FR-03: percobaan 403 oleh pengguna login dicatat ke audit_logs.
        $middleware->web(append: [\App\Http\Middleware\LogForbiddenAttempts::class]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // PRD 5.9 + FR-41: evaluasi offline & prediksi penuh tiap jam.
        $schedule->job(new DetectOfflineDevices)->hourly();
        $schedule->job(new RefreshPredictions)->hourly();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
