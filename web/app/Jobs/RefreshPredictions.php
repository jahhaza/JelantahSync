<?php

namespace App\Jobs;

use App\Services\PredictionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Job per jam: segarkan tabel predictions (FR-41). */
class RefreshPredictions implements ShouldQueue
{
    use Queueable;

    public function handle(PredictionService $predictions): void
    {
        $predictions->refresh();
    }
}
