<?php

use App\Domain\Anomalies\AnomalyService;
use App\Domain\Devices\Data\DeviceEventData;
use App\Domain\Devices\EventRecorder;
use App\Models\Deposit;
use App\Models\Device;
use App\Services\PickupService;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(fn () => $this->seed());

// Review PR #1 F1: kegagalan handler domain tidak boleh membuat setoran hilang permanen.
it('membatalkan event mentah bila handler gagal, lalu memproses ulang kiriman berikutnya', function () {
    $failing = new class(app(AnomalyService::class), app(PickupService::class)) extends EventRecorder
    {
        public bool $fail = true;

        public function record(Device $device, int $eventId, DeviceEventData $event): void
        {
            if ($this->fail) {
                throw new RuntimeException('handler gagal');
            }
            parent::record($device, $eventId, $event);
        }
    };
    app()->instance(EventRecorder::class, $failing);

    $body = jsSyncBody([jsDeposit(1)]);
    $send = fn () => test()->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);

    expect($send()->status())->toBe(500)
        ->and(DB::table('device_events')->count())->toBe(0);

    $failing->fail = false;
    $send()->assertOk()->assertJsonPath('ack', [1])->assertJsonPath('duplicate', []);

    expect(Deposit::query()->count())->toBe(1);
});
