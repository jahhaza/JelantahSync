<?php

namespace App\Domain\Anomalies;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Parser jam operasional SWK berformat "HH:MM-HH:MM" (WIB).
 * Mendukung rentang yang melewati tengah malam, mis. 20:00-02:00.
 */
class OpenHours
{
    public static function contains(?string $openHours, CarbonInterface $moment): bool
    {
        $moment = $moment->copy()->timezone(config('jelantahsync.timezone.display'));

        if (! is_string($openHours) || ! preg_match('/^(\d{2}):(\d{2})-(\d{2}):(\d{2})$/', trim($openHours), $m)) {
            // Tanpa data jam operasional, anggap selalu buka agar tidak buta.
            return true;
        }

        $now = $moment->hour * 60 + $moment->minute;
        $start = (int) $m[1] * 60 + (int) $m[2];
        $end = (int) $m[3] * 60 + (int) $m[4];

        if ($start === $end) {
            return true;
        }

        return $start < $end
            ? $now >= $start && $now < $end
            : $now >= $start || $now < $end;
    }
}
