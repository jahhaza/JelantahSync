<?php

namespace App\Domain\Devices;

use App\Domain\Devices\Adapters\EspNodeAdapter;
use App\Domain\Devices\Adapters\MqttBridgeAdapter;
use App\Domain\Devices\Adapters\VendorRvmAdapter;
use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\Exceptions\DeviceAuthException;
use App\Models\Device;

/** Adapter dipilih dari devices.protocol, bukan dari header (Revisi 3). */
class AdapterRegistry
{
    public function for(Device $device): DeviceAdapter
    {
        return match ($device->protocol) {
            'esp-node-v1' => app(EspNodeAdapter::class),
            'vendor-x' => app(VendorRvmAdapter::class),
            'mqtt-v1' => app(MqttBridgeAdapter::class),
            default => throw new DeviceAuthException('PROTOCOL_MISMATCH'),
        };
    }
}
