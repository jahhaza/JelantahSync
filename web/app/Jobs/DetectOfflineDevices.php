<?php

namespace App\Jobs;

use App\Domain\Anomalies\AnomalyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Job per jam: DEVICE_OFFLINE hanya saat jam operasional SWK (WIB). */
class DetectOfflineDevices implements ShouldQueue
{
    use Queueable;

    public function handle(AnomalyService $anomalies): void
    {
        $anomalies->detectOfflineDevices();
    }
}
