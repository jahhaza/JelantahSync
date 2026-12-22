<?php

namespace App\Domain\Devices\Adapters;

use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\Data\IngestResult;
use App\Domain\Devices\Exceptions\DeviceAuthException;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Stub transport MQTT (Fase 3).
 *
 * TODO(HW-10): bridge pesan MQTT ke pipeline yang sama.
 */
class MqttBridgeAdapter implements DeviceAdapter
{
    public function authenticate(Request $request): Device
    {
        // TODO(HW-10): autentikasi pesan MQTT.
        throw new DeviceAuthException('PROTOCOL_MISMATCH');
    }

    public function toEvents(Device $device, array $payload): Collection
    {
        // TODO(HW-10): normalisasi payload MQTT.
        throw new LogicException('MqttBridgeAdapter belum diimplementasikan (HW-10).');
    }

    public function buildResponse(Device $device, IngestResult $result): array
    {
        // TODO(HW-10): ack MQTT.
        throw new LogicException('MqttBridgeAdapter belum diimplementasikan (HW-10).');
    }

    public function source(Device $device): string
    {
        return (string) $device->source;
    }
}
