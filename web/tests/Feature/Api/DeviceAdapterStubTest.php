<?php

use App\Domain\Devices\Adapters\MqttBridgeAdapter;
use App\Domain\Devices\Adapters\VendorRvmAdapter;
use App\Models\Device;

it('menyiapkan stub VendorRvmAdapter (HW-07)', function () {
    $this->markTestSkipped('HW-07: menunggu node fisik');

    $adapter = new VendorRvmAdapter;
    expect(fn () => $adapter->toEvents(Device::first(), []))->toThrow(LogicException::class);
});

it('menyiapkan stub MqttBridgeAdapter (HW-10)', function () {
    $this->markTestSkipped('HW-10: menunggu node fisik');

    $adapter = new MqttBridgeAdapter;
    expect(fn () => $adapter->toEvents(Device::first(), []))->toThrow(LogicException::class);
});
