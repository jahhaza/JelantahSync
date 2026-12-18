<?php

namespace App\Domain\Devices\Adapters;

use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\Data\DeviceEventData;
use App\Domain\Devices\Data\IngestResult;
use App\Domain\Devices\Exceptions\DeviceAuthException;
use App\Models\Device;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Protokol esp-node-v1 (simulator, Wokwi, node fisik Fase 2).
 * Kontrak: docs/device-api-v1.yaml.
 */
class EspNodeAdapter implements DeviceAdapter
{
    public function authenticate(Request $request): Device
    {
        $device = $request->attributes->get('device');

        if (! $device instanceof Device) {
            throw new DeviceAuthException('DEVICE_MISMATCH');
        }

        $signature = strtolower((string) $request->header('X-Signature', ''));
        $expected = hash_hmac('sha256', $request->getContent(), $device->secret_encrypted);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            throw new DeviceAuthException('BAD_SIGNATURE');
        }

        return $device;
    }

    public function toEvents(Device $device, array $payload): Collection
    {
        $events = $payload['events'] ?? [];

        if (! is_array($events)) {
            return collect();
        }

        return collect($events)->map(function ($event): DeviceEventData {
            $raw = is_array($event) ? $event : [];
            $seq = isset($raw['seq']) && is_numeric($raw['seq']) ? (int) $raw['seq'] : null;
            $type = isset($raw['type']) && is_string($raw['type']) ? $raw['type'] : null;

            $ts = null;
            if (isset($raw['ts']) && is_string($raw['ts'])) {
                try {
                    $ts = Carbon::parse($raw['ts'])->utc();
                } catch (Throwable) {
                    $ts = null;
                }
            }

            return new DeviceEventData($seq, $type, $ts, $raw);
        });
    }

    public function buildResponse(Device $device, IngestResult $result): array
    {
        return [
            'ack' => $result->ack,
            'duplicate' => $result->duplicate,
            'rejected' => $result->rejected,
            'config_version' => (int) $device->config_version,
            'server_time' => now()->utc()->toIso8601ZuluString(),
        ];
    }

    public function source(Device $device): string
    {
        return (string) $device->source;
    }
}
