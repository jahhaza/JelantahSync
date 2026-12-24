<?php

namespace App\Services;

use App\Domain\Anomalies\AnomalyService;
use App\Models\Device;
use App\Models\Pickup;
use App\Models\RouteStop;
use App\Models\Telemetry;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** FR-62/FR-63: pencocokan drain ke stop rencana + konfirmasi manual. */
class PickupService
{
    public function __construct(
        private readonly AnomalyService $anomalies,
        private readonly AuditLogService $audit,
    ) {}

    /** Stop "planned" device pada route tanggal yang sama (WIB). */
    public function matchRouteStop(Device $device, CarbonInterface $drainedAt): ?RouteStop
    {
        $date = $drainedAt->copy()->timezone(config('jelantahsync.timezone.display'))->toDateString();

        return RouteStop::query()
            ->where('device_id', $device->id)
            ->where('status', 'planned')
            ->whereHas('route', fn ($query) => $query->where('date', $date))
            ->orderByDesc('id')
            ->first();
    }

    /**
     * FR-63: konfirmasi manual oleh collector (cadangan bila event drain hilang).
     * Volume dari input, atau estimasi dari telemetri terakhir. Titik yang sudah diangkut
     * tidak dicatat dua kali: kiriman ganda mendapat catatan yang sudah ada.
     */
    public function confirmManual(Device $device, ?float $volumeL = null, ?User $collector = null, ?RouteStop $stop = null): Pickup
    {
        $stop ??= $this->matchRouteStop($device, Carbon::now());

        return DB::transaction(function () use ($device, $volumeL, $collector, $stop) {
            $stop = $stop ? RouteStop::query()->lockForUpdate()->find($stop->id) : null;
            $recorded = $stop?->status === 'picked_up' ? Pickup::query()->where('route_stop_id', $stop->id)->first() : null;

            return $recorded ?? $this->recordManual($device, $volumeL, $collector, $stop);
        });
    }

    private function recordManual(Device $device, ?float $volumeL, ?User $collector, ?RouteStop $stop): Pickup
    {
        if ($volumeL === null) {
            $levelPct = (float) (Telemetry::query()
                ->where('device_id', $device->id)
                ->orderByDesc('device_ts')
                ->orderByDesc('id')
                ->value('level_pct') ?? 0);
            $volumeL = $levelPct / 100 * (float) $device->tank_capacity_l;
        }

        $pickup = Pickup::create([
            'device_id' => $device->id,
            'collector_id' => $collector?->id,
            'route_stop_id' => $stop?->id,
            'drained_at' => Carbon::now(),
            'volume_l' => round($volumeL, 2),
            'confirmed_by' => 'manual',
        ]);

        $stop?->update(['status' => 'picked_up']);

        $this->anomalies->open('MANUAL_DRAIN', 'low', $device->id, null, [
            'pickup_id' => $pickup->id,
            'volume_l' => $pickup->volume_l,
        ]);

        $this->audit->record(auth()->user() ?? $collector, 'pickup.confirmed_manual', $pickup, [
            'device_id' => $device->id,
            'device_code' => $device->code,
            'collector_id' => $collector?->id,
            'route_stop_id' => $stop?->id,
            'volume_l' => (float) $pickup->volume_l,
        ]);

        return $pickup;
    }
}
