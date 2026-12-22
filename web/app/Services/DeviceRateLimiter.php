<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Facades\Cache;

/**
 * Rate limit sliding 60 detik per device (Revisi 3). Cache array cukup untuk
 * satu proses; produksi memakai cache database.
 *
 * shortcut: sliding window in-memory per request, cukup untuk 60 req/menit;
 * ganti ke Redis sorted set bila trafik/instance bertambah.
 */
class DeviceRateLimiter
{
    /** @return array{0: bool, 1: int} [diizinkan, retry_after_detik] */
    public function attempt(Device $device, ?int $limit = null, int $windowSeconds = 60): array
    {
        $limit ??= (int) config('jelantahsync.device_api.rate_limit_per_minute');
        $key = 'device-rate:'.$device->id;
        $now = microtime(true);

        $hits = Cache::get($key, []);
        if (! is_array($hits)) {
            $hits = [];
        }

        $hits = array_values(array_filter($hits, fn ($ts) => $ts > $now - $windowSeconds));

        if (count($hits) >= $limit) {
            $retryAfter = (int) ceil($windowSeconds - ($now - $hits[0]));

            return [false, max(1, $retryAfter)];
        }

        $hits[] = $now;
        Cache::put($key, $hits, $windowSeconds * 2);

        return [true, 0];
    }
}
