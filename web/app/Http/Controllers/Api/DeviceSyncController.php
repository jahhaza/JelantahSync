<?php

namespace App\Http\Controllers\Api;

use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\EventIngestor;
use App\Models\Device;
use App\Services\DeviceRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/devices/{device_id}/sync (FR-20–24).
 * Autentikasi sudah dilakukan middleware; di sini urutan 422 -> 413 -> 429.
 */
class DeviceSyncController
{
    public function __invoke(
        Request $request,
        EventIngestor $ingestor,
        DeviceRateLimiter $limiter,
    ): JsonResponse {
        /** @var Device $device */
        $device = $request->attributes->get('device');
        /** @var DeviceAdapter $adapter */
        $adapter = $request->attributes->get('adapter');

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload)) {
            return response()->json(['code' => 'INVALID_PAYLOAD'], 422);
        }

        $events = $payload['events'] ?? null;
        if (! is_array($events) || ! array_is_list($events)) {
            return response()->json(['code' => 'INVALID_PAYLOAD'], 422);
        }

        if (count($events) > (int) config('jelantahsync.device_api.max_events')) {
            return response()->json(['code' => 'BATCH_TOO_LARGE'], 413);
        }

        [$allowed, $retryAfter] = $limiter->attempt($device);
        if (! $allowed) {
            return response()->json(['code' => 'RATE_LIMITED'], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $result = $ingestor->ingest(
            $device,
            $adapter,
            $payload,
            (string) $request->ip(),
            isset($payload['fw']) && is_string($payload['fw']) ? $payload['fw'] : null,
            isset($payload['queue_len']) && is_numeric($payload['queue_len']) ? (int) $payload['queue_len'] : null,
        );

        return response()->json($adapter->buildResponse($device->refresh(), $result));
    }
}
