<?php

namespace App\Http\Controllers\Api;

use App\Models\Device;
use App\Services\DeviceRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/devices/{device_id}/config.
 *
 * W1.1 hanya bentuk respons minimum agar test vector HMAC (body kosong) hijau;
 * whitelist kartu penuh + ack perintah dikerjakan di W1.2.
 */
class DeviceConfigController
{
    public function __invoke(Request $request, DeviceRateLimiter $limiter): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        [$allowed, $retryAfter] = $limiter->attempt($device);
        if (! $allowed) {
            return response()->json(['code' => 'RATE_LIMITED'], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        return response()->json([
            'config_version' => (int) $device->config_version,
            // TODO(W1.2): whitelist kartu aktif + perintah tertunda.
            'cards' => [],
            'thresholds' => [
                'density_min' => (float) config('jelantahsync.thresholds.density_min'),
                'density_max' => (float) config('jelantahsync.thresholds.density_max'),
                'max_deposit_ml' => (int) config('jelantahsync.thresholds.max_deposit_ml'),
            ],
            'points_per_kg' => (float) config('jelantahsync.points.per_kg'),
            'commands' => [],
        ]);
    }
}
