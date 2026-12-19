<?php

use App\Models\DeviceEvent;
use App\Services\SyncLogService;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsSyncLogRequest(array $events, array $extra = [])
{
    $body = jsSyncBody($events, $extra);

    return test()->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
}

it('meringkas Log Sync per perangkat termasuk duplikat dan event ditolak', function () {
    $service = app(SyncLogService::class);
    $device = jsDevice();

    jsSyncLogRequest([jsTelemetry(1)], ['queue_len' => 3])->assertOk();

    // Kirim ulang seq 1 -> duplicate; seq 2 skema salah -> rejected.
    jsSyncLogRequest([
        jsTelemetry(1),
        ['seq' => 2, 'type' => 'deposit', 'ts' => '2026-12-20T18:21:05+07:00', 'card_uid' => '04A10001'],
    ], ['queue_len' => 0])->assertOk()
        ->assertJsonPath('duplicate', [1])
        ->assertJsonPath('rejected', [['seq' => 2, 'code' => 'INVALID_EVENT']]);

    $summary = $service->summary($device->refresh());

    expect($summary['device_code'])->toBe('JS-SWK-001')
        ->and($summary['accepted_events'])->toBe(1)
        ->and($summary['duplicate_events'])->toBe(1)
        ->and($summary['rejected_events'])->toBe(1)
        ->and($summary['total_events'])->toBe(2)
        ->and($summary['queue_len'])->toBe(0)
        ->and($summary['last_sync_at'])->not->toBeNull()
        ->and($summary['firmware_version'])->toBe('0.1.0');

    $manualAccepted = DeviceEvent::query()->where('device_id', $device->id)->where('ingest_status', 'accepted')->count();
    expect($summary['accepted_events'])->toBe($manualAccepted);
});

it('menampilkan daftar event per device dengan filter tanggal, status, dan tipe', function () {
    $service = app(SyncLogService::class);
    $device = jsDevice();
    $tz = config('jelantahsync.timezone.display');
    $today = now()->timezone($tz)->format('Y-m-d');

    jsSyncLogRequest([
        jsTelemetry(1),
        ['seq' => 2, 'type' => 'deposit', 'ts' => '2026-12-20T18:21:05+07:00', 'card_uid' => '04A10001'],
    ])->assertOk();

    $all = $service->events(['device_id' => $device->id]);
    expect($all->total())->toBe(2)
        ->and($all->items()[0]['seq'])->toBe(2)
        ->and($all->items()[0]['status'])->toBe('rejected')
        ->and($all->items()[0]['reason'])->toBe('INVALID_EVENT')
        ->and($all->items()[1]['seq'])->toBe(1)
        ->and($all->items()[1]['status'])->toBe('accepted')
        ->and($all->items()[1]['device_code'])->toBe('JS-SWK-001');

    expect($service->events(['device_id' => $device->id, 'status' => 'rejected'])->total())->toBe(1)
        ->and($service->events(['device_id' => $device->id, 'type' => 'telemetry'])->total())->toBe(1)
        ->and($service->events(['device_id' => $device->id, 'from' => $today, 'to' => $today])->total())->toBe(2)
        ->and($service->events(['device_id' => $device->id, 'from' => '2099-01-01'])->total())->toBe(0)
        ->and($service->events(['device_id' => 999999])->total())->toBe(0);
});
