<?php

use App\Models\Card;
use App\Models\Device;
use App\Models\PointsRule;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsConfig(string $deviceCode, array $override = []): array
{
    $device = Device::query()->where('code', $deviceCode)->firstOrFail();

    return array_merge([
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_DEVICE_ID' => $deviceCode,
        'HTTP_X_SIGNATURE' => jsSign('', $device->secret_encrypted),
        'HTTP_X_PROTOCOL' => 'esp-node-v1',
    ], $override);
}

it('mengirim whitelist kartu aktif SWK device + collector, bukan SWK lain', function () {
    $device = jsDevice();

    $response = $this->call('GET', '/api/v1/devices/JS-SWK-001/config', [], [], [], jsConfig('JS-SWK-001'))
        ->assertOk()
        ->assertJsonPath('config_version', (int) $device->config_version)
        ->assertJsonPath('commands', []);

    $cards = collect($response->json('cards'));

    expect($cards->pluck('uid_hash'))->toContain(Card::hashUid('04A10001'))
        ->and($cards->firstWhere('uid_hash', Card::hashUid('04A10001'))['role'])->toBe('vendor')
        ->and($cards->pluck('uid_hash'))->toContain(Card::hashUid('04FF0011'))
        ->and($cards->firstWhere('uid_hash', Card::hashUid('04FF0011'))['role'])->toBe('collector')
        // Kartu pedagang SWK-002 tidak boleh ikut.
        ->and($cards->pluck('uid_hash'))->not->toContain(Card::hashUid('04A10002'));

    expect($response->json('thresholds'))->toHaveKeys(['density_min', 'density_max', 'max_deposit_ml'])
        ->and((float) $response->json('points_per_kg'))->toBe(10.0);
});

it('menaikkan config_version dan menghilangkan kartu yang dinonaktifkan', function () {
    $before = (int) jsDevice()->config_version;

    $card = Card::query()->where('uid_hash', Card::hashUid('04A10001'))->firstOrFail();
    $card->update(['is_active' => false]);

    $after = (int) jsDevice()->config_version;

    expect($after)->toBeGreaterThan($before);

    $cards = collect($this->call('GET', '/api/v1/devices/JS-SWK-001/config', [], [], [], jsConfig('JS-SWK-001'))
        ->assertOk()
        ->json('cards'));

    expect($cards->pluck('uid_hash'))->not->toContain(Card::hashUid('04A10001'))
        ->and($cards->pluck('uid_hash'))->toContain(Card::hashUid('04FF0011'));
});

it('memakai points_rules yang berlaku saat ini untuk points_per_kg config', function () {
    PointsRule::create([
        'per_kg' => 25,
        'valid_from' => now()->subHour(),
        'valid_to' => null,
        'notes' => 'aturan baru',
    ]);

    $this->call('GET', '/api/v1/devices/JS-SWK-001/config', [], [], [], jsConfig('JS-SWK-001'))
        ->assertOk()
        ->assertJsonPath('points_per_kg', 25);
});

it('mengembalikan 501 NOT_IMPLEMENTED untuk ack perintah dan 401 tanpa signature', function () {
    $this->call('POST', '/api/v1/devices/JS-SWK-001/commands/55/ack', [], [], [], jsConfig('JS-SWK-001'))
        ->assertStatus(501)
        ->assertJsonPath('code', 'NOT_IMPLEMENTED')
        ->assertJsonPath('ref', 'HW-03');

    $this->call('POST', '/api/v1/devices/JS-SWK-001/commands/55/ack', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_DEVICE_ID' => 'JS-SWK-001',
        'HTTP_X_PROTOCOL' => 'esp-node-v1',
    ])->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_SIGNATURE');
});
