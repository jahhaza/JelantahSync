<?php

use App\Models\Anomaly;
use App\Models\DeviceAuthFailure;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';


beforeEach(function () {
    $this->seed();
});

it('lolos test vector HMAC, menolak 1 byte diubah, dan config body kosong 200', function () {
    $vectors = json_decode(file_get_contents(base_path('../docs/test-vectors/hmac.json')), true);

    $valid = $vectors['cases'][0];
    $this->call('POST', $valid['path'], [], [], [], jsHeaders($valid['body'], [
        'HTTP_X_SIGNATURE' => $valid['signature'],
    ]), $valid['body'])
        ->assertOk()
        ->assertJsonPath('ack', [1024]);

    $tampered = $vectors['cases'][1];
    $this->call('POST', $tampered['path'], [], [], [], jsHeaders($tampered['body'], [
        'HTTP_X_SIGNATURE' => $tampered['signature'],
    ]), $tampered['body'])
        ->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_SIGNATURE');

    expect(DeviceAuthFailure::query()->where('reason', 'BAD_SIGNATURE')->count())->toBe(1);

    $config = $vectors['cases'][2];
    $this->call('GET', $config['path'], [], [], [], jsHeaders($config['body'], [
        'HTTP_X_SIGNATURE' => $config['signature'],
    ]), $config['body'])
        ->assertOk()
        ->assertJsonStructure(['config_version', 'cards', 'thresholds', 'points_per_kg', 'commands']);
});

it('idempoten: kiriman ulang semua duplicate dan jumlah baris tetap', function () {
    $body = jsSyncBody([jsTelemetry(7)]);
    $device = jsDevice();

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertOk()
        ->assertJsonPath('ack', [7]);

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertOk()
        ->assertJsonPath('ack', [])
        ->assertJsonPath('duplicate', [7]);

    expect(DB::table('device_events')->where('device_id', $device->id)->count())->toBe(1);
});

it('menolak 51 event dengan 413 tanpa menyimpan apa pun', function () {
    $events = [];
    for ($i = 0; $i < 51; $i++) {
        $events[] = jsTelemetry(100 + $i);
    }
    $body = jsSyncBody($events);

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertStatus(413)
        ->assertJsonPath('code', 'BATCH_TOO_LARGE');

    expect(DB::table('device_events')->count())->toBe(0);
});

it('menyimpan event skema salah sebagai rejected INVALID_EVENT', function () {
    $invalid = [
        'seq' => 500,
        'type' => 'deposit',
        'ts' => '2026-12-20T18:21:05+07:00',
        'card_uid' => '04A1B2C3', // weight_g/volume_ml/accepted sengaja hilang
    ];
    $body = jsSyncBody([$invalid]);

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertOk()
        ->assertJsonPath('ack', [])
        ->assertJsonPath('rejected', [['seq' => 500, 'code' => 'INVALID_EVENT']]);

    $event = DB::table('device_events')->where('seq', 500)->first();
    expect($event)->not->toBeNull()
        ->and($event->ingest_status)->toBe('rejected');
});

it('mendeteksi SEQ_GAP dan menutupnya otomatis saat celah terisi', function () {
    $send = function (array $events) {
        $body = jsSyncBody($events);

        return $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
    };

    $send([jsTelemetry(1)])->assertOk();

    // Loncat 2..4 -> satu anomali interval.
    $send([jsTelemetry(5)])->assertOk();

    $gap = Anomaly::query()->where('code', 'SEQ_GAP')->where('status', 'terbuka')->first();
    expect($gap)->not->toBeNull()
        ->and($gap->detail['from'])->toBe(2)
        ->and($gap->detail['to'])->toBe(4);

    // Kirim ulang seq 5 (duplikat) tidak menambah anomali.
    $send([jsTelemetry(5)])->assertOk()->assertJsonPath('duplicate', [5]);
    expect(Anomaly::query()->where('code', 'SEQ_GAP')->count())->toBe(1);

    $send([jsTelemetry(2), jsTelemetry(3), jsTelemetry(4)])->assertOk();

    expect($gap->refresh()->status)->toBe('selesai');
});

it('tidak membuat SEQ_GAP untuk batch kontigu multi-event dan menutup celah per interval', function () {
    $send = function (array $events) {
        $body = jsSyncBody($events);

        return $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
    };

    // (a) dua batch kontigu multi-event -> 0 anomali.
    $send([jsTelemetry(1), jsTelemetry(2), jsTelemetry(3)])->assertOk();
    $send([jsTelemetry(4), jsTelemetry(5)])->assertOk();

    expect(Anomaly::query()->where('code', 'SEQ_GAP')->count())->toBe(0);

    // (b) loncat dari 5 ke 8 -> satu interval 6..7.
    $send([jsTelemetry(8)])->assertOk();

    $gap = Anomaly::query()->where('code', 'SEQ_GAP')->where('status', 'terbuka')->first();
    expect(Anomaly::query()->where('code', 'SEQ_GAP')->count())->toBe(1)
        ->and($gap->detail['from'])->toBe(6)
        ->and($gap->detail['to'])->toBe(7);

    // (c) sebagian terisi -> tetap terbuka; lengkap -> tutup.
    $send([jsTelemetry(6)])->assertOk();
    expect($gap->refresh()->status)->toBe('terbuka');

    $send([jsTelemetry(7)])->assertOk();
    expect($gap->refresh()->status)->toBe('selesai');

    // (d) duplikat tidak menambah anomali.
    $send([jsTelemetry(5), jsTelemetry(6)])->assertOk()->assertJsonPath('duplicate', [5, 6]);

    expect(Anomaly::query()->where('code', 'SEQ_GAP')->count())->toBe(1);
});

it('menutup celah tanpa membuat anomali baru saat batch mengisi interval yang ada', function () {
    $send = function (array $events) {
        $body = jsSyncBody($events);

        return $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
    };

    $send([jsTelemetry(1), jsTelemetry(2)])->assertOk();
    $send([jsTelemetry(9)])->assertOk();

    $gap = Anomaly::query()->where('code', 'SEQ_GAP')->where('status', 'terbuka')->firstOrFail();
    expect($gap->detail['from'])->toBe(3)
        ->and($gap->detail['to'])->toBe(8);

    // Isi sebagian celah sekaligus (batch kontigu) -> tetap terbuka, tanpa anomali baru.
    $send([jsTelemetry(3), jsTelemetry(4), jsTelemetry(5)])->assertOk();

    expect($gap->refresh()->status)->toBe('terbuka')
        ->and(Anomaly::query()->where('code', 'SEQ_GAP')->count())->toBe(1);

    $send([jsTelemetry(6), jsTelemetry(7), jsTelemetry(8)])->assertOk();

    expect($gap->refresh()->status)->toBe('selesai');
});

it('membatasi 60 request per menit per device dengan Retry-After', function () {
    $body = jsSyncBody([jsTelemetry(900)]);

    for ($i = 0; $i < 60; $i++) {
        $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
            ->assertOk();
    }

    $response = $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertStatus(429)
        ->assertJsonPath('code', 'RATE_LIMITED');

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
});

it('menegakkan urutan 404 -> 401 -> 403 -> 422', function () {
    // 404 device tidak dikenal, tanpa header.
    $this->call('POST', '/api/v1/devices/JS-NOPE/sync', [], [], [], [], '{}')
        ->assertStatus(404)
        ->assertJsonPath('code', 'UNKNOWN_DEVICE');

    $body = jsSyncBody([jsTelemetry(1)]);

    // 401: X-Device-Id beda dengan path.
    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body, [
        'HTTP_X_DEVICE_ID' => 'JS-SWK-002',
    ]), $body)->assertStatus(401);

    // 401: X-Protocol beda.
    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body, [
        'HTTP_X_PROTOCOL' => 'vendor-x',
    ]), $body)->assertStatus(401);

    // 401: signature salah, walau device nonaktif (401 didahulukan).
    jsDevice()->update(['status' => 'disabled']);

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body, [
        'HTTP_X_SIGNATURE' => str_repeat('0', 64),
    ]), $body)->assertStatus(401);

    // 403: device nonaktif dengan signature benar.
    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertStatus(403)
        ->assertJsonPath('code', 'DEVICE_DISABLED');

    // 422: body bukan JSON / tanpa events.
    jsDevice()->update(['status' => 'active']);

    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders('{'), '{')
        ->assertStatus(422);

    $noEvents = '{"fw":"0.1.0"}';
    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($noEvents), $noEvents)
        ->assertStatus(422);

    expect(DeviceAuthFailure::query()->where('reason', 'DEVICE_ID_MISMATCH')->count())->toBe(1)
        ->and(DeviceAuthFailure::query()->where('reason', 'PROTOCOL_MISMATCH')->count())->toBe(1)
        ->and(DeviceAuthFailure::query()->where('reason', 'BAD_SIGNATURE')->count())->toBe(1);
});

it('memperbarui status device dari sync sukses', function () {
    $body = jsSyncBody([
        jsTelemetry(1, ['rssi' => -77]),
        jsTelemetry(2, ['type' => 'deposit', 'seq' => 2, 'card_uid' => '04A1B2C3']),
    ], ['fw' => '0.2.0', 'queue_len' => 4]);

    // Event deposit tanpa field wajib -> rejected, telemetry tetap ack.
    $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body)
        ->assertOk();

    $device = jsDevice()->refresh();

    expect($device->last_seen_at)->not->toBeNull()
        ->and($device->last_ip)->not->toBeNull()
        ->and($device->firmware_version)->toBe('0.2.0')
        ->and($device->last_queue_len)->toBe(4)
        ->and($device->rssi_last)->toBe(-77);
});

it('membuat anomali AUTH_FAIL pada kegagalan ke-5 dalam 60 menit', function () {
    $body = jsSyncBody([jsTelemetry(1)]);
    $headers = jsHeaders($body, ['HTTP_X_SIGNATURE' => str_repeat('1', 64)]);

    for ($i = 0; $i < 5; $i++) {
        $this->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], $headers, $body)
            ->assertStatus(401);
    }

    $anomaly = Anomaly::query()->where('code', 'AUTH_FAIL')->first();

    expect($anomaly)->not->toBeNull()
        ->and($anomaly->status)->toBe('terbuka')
        ->and($anomaly->detail['count'])->toBe(5);
});

it('menolak rate limit pada config juga (semua endpoint device)', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->call('GET', '/api/v1/devices/JS-SWK-001/config', [], [], [], jsHeaders(''), '')
            ->assertOk();
    }

    $this->call('GET', '/api/v1/devices/JS-SWK-001/config', [], [], [], jsHeaders(''), '')
        ->assertStatus(429);
});

it('menolak event bernilai di luar batas kolom tanpa menggagalkan event lain di batch', function (array $event) {
    jsSend([$event, jsTelemetry(2)])->assertOk()->assertJson(['ack' => [2], 'rejected' => [['seq' => 1, 'code' => 'INVALID_EVENT']]]);

    expect(DB::table('device_events')->where('ingest_status', 'rejected')->count())->toBe(1);
})->with([
    'jenis panjang' => [fn () => jsTelemetry(1, ['type' => str_repeat('x', 40)])],
    'berat' => [fn () => jsDeposit(1, ['weight_g' => 1e12])],
    'volume' => [fn () => jsDeposit(1, ['volume_ml' => 1e12])],
    'densitas' => [fn () => jsDeposit(1, ['density' => 1000])],
    'poin' => [fn () => jsDeposit(1, ['device_points' => 1000000000000])],
    'level' => [fn () => jsTelemetry(1, ['level_cm' => 99999])],
    'level teks tak hingga' => [fn () => jsTelemetry(1, ['level_cm' => '1e500'])],
    'rssi' => [fn () => jsTelemetry(1, ['rssi' => 1000000000000])],
    'karakter NUL' => [fn () => jsDeposit(1, ['card_uid' => "04\0A1", 'catatan' => "a\\\0b"])],
]);

it('memotong versi firmware dan panjang antrean yang melebihi kolom', function () {
    jsSend([jsTelemetry(1)], ['fw' => str_repeat('9', 200), 'queue_len' => 1e12])->assertOk();

    expect(jsDevice()->firmware_version)->toHaveLength(32)->and(jsDevice()->last_queue_len)->toBe(2147483647);
});
