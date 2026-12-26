<?php

/*
| Helper bersama test Device API (di-require eksplisit oleh tiap file test).
*/

use App\Models\Device;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function jsSign(string $body, string $secret = 'test-secret-JS-SWK-001'): string
{
    return hash_hmac('sha256', $body, $secret);
}

/** @param array<string, string> $override */
function jsHeaders(string $body, array $override = []): array
{
    return array_merge([
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_DEVICE_ID' => 'JS-SWK-001',
        'HTTP_X_SIGNATURE' => jsSign($body),
        'HTTP_X_PROTOCOL' => 'esp-node-v1',
    ], $override);
}

/** @param array<int, array<string, mixed>> $events */
function jsSyncBody(array $events, array $extra = []): string
{
    return json_encode(array_merge(['fw' => '0.1.0', 'queue_len' => count($events), 'events' => $events], $extra));
}

/** @return array<string, mixed> */
function jsTelemetry(int $seq, array $override = []): array
{
    return array_merge([
        'seq' => $seq,
        'type' => 'telemetry',
        'ts' => '2026-12-20T21:05:00+07:00',
        'level_cm' => 29.2,
        'rssi' => -82,
        'uptime_s' => 86400,
    ], $override);
}

/** @return array<string, mixed> */
function jsDeposit(int $seq, array $override = []): array
{
    return array_merge([
        'seq' => $seq,
        'type' => 'deposit',
        'ts' => '2026-12-20T18:21:05+07:00',
        'card_uid' => '04A10001',
        'weight_g' => 1000,
        'volume_ml' => 1092.9,
        'density' => 0.915,
        'water_detected' => false,
        'accepted' => true,
        'device_points' => 10,
    ], $override);
}

/** @return array<string, mixed> */
function jsDrain(int $seq, array $override = []): array
{
    return array_merge([
        'seq' => $seq,
        'type' => 'drain',
        'ts' => '2026-12-20T20:00:00+07:00',
        'card_uid' => '04FF0011',
        'level_before_cm' => 3,   // 90%
        'level_after_cm' => 24,   // 20%
        'button_pressed' => true,
    ], $override);
}

/** Kirim batch ke endpoint sync JS-SWK-001 dengan tanda tangan test vector. */
function jsSend(array $events, array $extra = [])
{
    $body = jsSyncBody($events, $extra);

    return test()->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
}

function jsDevice(): Device
{
    return Device::query()->where('code', 'JS-SWK-001')->firstOrFail();
}

/** @param list<array{0: string, 1: float}> $points */
/** @param list<array{0: string, 1: float}> $points */
function jsTelemetryRows(Device $device, array $points): void
{
    foreach ($points as [$ts, $levelPct]) {
        DB::table('telemetry')->insert([
            'device_id' => $device->id,
            'device_ts' => Carbon::parse($ts),
            'level_cm' => round($device->tank_height_cm * (1 - $levelPct / 100), 2),
            'level_pct' => $levelPct,
            'rssi' => -70,
            'door_open' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
