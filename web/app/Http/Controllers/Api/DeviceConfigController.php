<?php

namespace App\Http\Controllers\Api;

use App\Models\Card;
use App\Models\Device;
use App\Models\PointsRule;
use App\Models\Vendor;
use App\Services\DeviceRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/devices/{device_id}/config (FR-25).
 *
 * Whitelist kartu: kartu aktif milik pedagang di SWK device ini + semua kartu
 * collector aktif. Kartu nonaktif / pedagang SWK lain tidak ikut.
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

        $vendorIds = Vendor::query()->where('swk_id', $device->swk_id)->select('id');

        $cards = Card::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->where('holder_type', 'collector')
                ->orWhere(fn ($q) => $q->where('holder_type', 'vendor')->whereIn('holder_id', $vendorIds)))
            ->orderBy('uid_hash')
            ->get(['uid_hash', 'holder_type'])
            ->map(fn (Card $card) => [
                'uid_hash' => $card->uid_hash,
                'role' => $card->holder_type,
            ])
            ->all();

        return response()->json([
            'config_version' => (int) $device->config_version,
            'cards' => $cards,
            'thresholds' => [
                'density_min' => (float) config('jelantahsync.thresholds.density_min'),
                'density_max' => (float) config('jelantahsync.thresholds.density_max'),
                'max_deposit_ml' => (int) config('jelantahsync.thresholds.max_deposit_ml'),
            ],
            'points_per_kg' => PointsRule::perKgAt(now()),
            // [HW-03] perintah ke mesin belum aktif di MVP.
            'commands' => [],
        ]);
    }
}
