<?php

namespace App\Domain\Devices;

use App\Models\Anomaly;
use App\Models\Device;
use App\Models\DeviceAuthFailure;
use Illuminate\Support\Carbon;

/**
 * Catat 401 pada device yang ada + evaluasi AUTH_FAIL sliding 60 menit
 * saat insert (Revisi 3). 404 tidak dicatat.
 */
class AuthFailureRecorder
{
    public function record(Device $device, string $reason, ?string $ip): void
    {
        DeviceAuthFailure::create([
            'device_id' => $device->id,
            'device_code' => $device->code,
            'reason' => $reason,
            'ip' => $ip,
        ]);

        $since = Carbon::now()->subHour();
        $count = DeviceAuthFailure::query()
            ->where('device_id', $device->id)
            ->where('created_at', '>=', $since)
            ->count();

        if ($count < (int) config('jelantahsync.anomaly.auth_fail_per_hour')) {
            return;
        }

        $open = Anomaly::query()
            ->where('device_id', $device->id)
            ->where('code', 'AUTH_FAIL')
            ->where('status', 'terbuka')
            ->first();

        if ($open) {
            $open->update(['detail' => ['count' => $count, 'window_minutes' => 60]]);
            return;
        }

        Anomaly::create([
            'code' => 'AUTH_FAIL',
            'severity' => 'high',
            'device_id' => $device->id,
            'detail' => ['count' => $count, 'window_minutes' => 60],
            'status' => 'terbuka',
        ]);
    }
}
