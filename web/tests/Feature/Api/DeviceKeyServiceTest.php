<?php

use App\Models\Device;
use App\Services\DeviceKeyService;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('membuat kunci plaintext sekali dan menyimpan versi terenkripsi', function () {
    $device = jsDevice();
    $service = app(DeviceKeyService::class);

    $secret = $service->create($device);

    expect($secret)->toHaveLength(40)
        ->and($service->current($device->refresh()))->toBe($secret);

    $raw = DB::table('devices')->where('id', $device->id)->value('secret_encrypted');

    expect($raw)->not->toBe($secret)
        ->and($raw)->not->toBeEmpty()
        ->and(DB::table('devices')->where('id', $device->id)->value('secret_encrypted'))->toBe($raw);
});

it('merotasi kunci sehingga kunci lama tidak berlaku', function () {
    $device = jsDevice();
    $service = app(DeviceKeyService::class);

    $first = $service->create($device);
    $second = $service->rotate($device->refresh());

    expect($second)->not->toBe($first)
        ->and($service->current($device->refresh()))->toBe($second)
        ->and($service->current($device))->not->toBe($first);
});
