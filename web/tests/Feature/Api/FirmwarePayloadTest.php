<?php

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Pickup;
use App\Models\Telemetry;

require_once __DIR__.'/helpers.php';

// firmware/contoh-sync.json dicetak oleh kode firmware sendiri (firmware/test_logic.cpp).
it('menerima kiriman firmware tanpa selisih poin', function () {
    $this->seed();
    $body = trim(file_get_contents(base_path('../firmware/contoh-sync.json')));

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertOk()
        ->assertJsonPath('ack', [101, 102, 103, 104, 105, 106])
        ->assertJsonPath('rejected', []);

    $deposits = Deposit::query()->orderBy('id')->get();
    expect($deposits->pluck('accepted')->all())->toBe([true, false, false])
        ->and($deposits->pluck('points')->all())->toBe([18, 0, 0])
        ->and($deposits->pluck('device_points')->all())->toBe([18, 0, 0])
        ->and($deposits->pluck('reject_reason')->all())->toBe([null, null, 'WATER'])
        ->and($deposits->pluck('water_detected')->all())->toBe([false, false, true])
        ->and($deposits->pluck('density')->all())->toBe([0.91, 0.909, 0.955])
        ->and(Telemetry::query()->count())->toBe(2)
        ->and(Pickup::query()->count())->toBe(1)
        ->and(Anomaly::query()->pluck('code')->all())->toBe([]);
});
