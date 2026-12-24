<?php

namespace App\Domain\Devices;

use App\Domain\Anomalies\AnomalyService;
use App\Domain\Devices\Data\DeviceEventData;
use App\Models\Anomaly;
use App\Models\Card;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Pickup;
use App\Models\PointsLedger;
use App\Models\PointsRule;
use App\Models\Telemetry;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PickupService;

/**
 * Menulis tabel domain (FR-50–52) untuk event accepted yang BARU tersimpan.
 * Duplicate/rejected tidak pernah sampai ke sini, jadi idempoten otomatis.
 */
class EventRecorder
{
    public function __construct(
        private readonly AnomalyService $anomalies,
        private readonly PickupService $pickups,
    ) {}

    public function record(Device $device, int $eventId, DeviceEventData $event): void
    {
        match ($event->type) {
            'telemetry' => $this->telemetry($device, $eventId, $event),
            'deposit' => $this->deposit($device, $eventId, $event),
            'drain' => $this->drain($device, $eventId, $event),
            default => null,
        };
    }

    private function telemetry(Device $device, int $eventId, DeviceEventData $event): void
    {
        $levelCm = (float) $event->raw['level_cm'];
        $levelPct = $this->levelPct($device, $levelCm);

        // Urutan menurut seq mesin: beberapa event bisa terjadi pada menit yang sama.
        $previous = Telemetry::query()
            ->join('device_events as e', 'e.id', '=', 'telemetry.event_id')
            ->where('e.device_id', $device->id)
            ->where('e.seq', '<', $event->seq)
            ->orderByDesc('e.seq')
            ->first(['telemetry.level_pct', 'e.seq']);

        Telemetry::create([
            'event_id' => $eventId,
            'device_id' => $device->id,
            'device_ts' => $event->deviceTs,
            'level_cm' => round($levelCm, 2),
            'level_pct' => $levelPct,
            'rssi' => isset($event->raw['rssi']) && is_numeric($event->raw['rssi'])
                ? (int) $event->raw['rssi']
                : null,
        ]);

        if ($previous) {
            $this->anomalies->levelDropNoDrain(
                $device,
                (float) $previous->level_pct,
                $levelPct,
                (int) $previous->seq,
                $event->seq,
            );
        }
    }

    private function deposit(Device $device, int $eventId, DeviceEventData $event): void
    {
        $raw = $event->raw;
        $weight = (float) $raw['weight_g'];
        $accepted = (bool) $raw['accepted'];
        $devicePoints = isset($raw['device_points']) && is_numeric($raw['device_points'])
            ? (int) $raw['device_points']
            : null;

        $card = $this->card((string) ($raw['card_uid'] ?? ''));
        $vendor = $card?->holder_type === 'vendor' ? Vendor::find($card->holder_id) : null;

        // Poin server otoritatif; device_points hanya pembanding (FR-51).
        $points = $accepted ? (int) round(PointsRule::perKgAt($event->deviceTs) * $weight / 1000) : 0;

        $deposit = Deposit::create([
            'event_id' => $eventId,
            'device_id' => $device->id,
            'vendor_id' => $vendor?->id,
            'device_ts' => $event->deviceTs,
            'weight_g' => $weight,
            'volume_ml' => (float) $raw['volume_ml'],
            'density' => isset($raw['density']) && is_numeric($raw['density']) ? (float) $raw['density'] : null,
            'water_detected' => (bool) ($raw['water_detected'] ?? false),
            'accepted' => $accepted,
            'reject_reason' => $raw['reject_reason'] ?? null,
            'points' => $points,
            'device_points' => $devicePoints,
        ]);

        if (! $accepted) {
            if ($deposit->reject_reason === 'WATER') {
                $this->anomalies->waterRejectRepeat($device, $vendor, $deposit->device_ts);
            }

            return;
        }

        $this->anomalies->depositOutlier($device, $vendor, $deposit);

        if ($vendor) {
            PointsLedger::create([
                'vendor_id' => $vendor->id,
                'delta' => $points,
                'reason' => 'deposit',
                'ref' => (string) $eventId,
            ]);
        }

        if ($devicePoints !== null && $devicePoints !== $points) {
            // Idempoten: event duplikat tidak sampai ke sini, jadi tidak perlu dedupe.
            Anomaly::create([
                'code' => 'POINT_MISMATCH',
                'severity' => 'low',
                'device_id' => $device->id,
                'vendor_id' => $vendor?->id,
                'detail' => [
                    'seq' => $event->seq,
                    'device_points' => $devicePoints,
                    'server_points' => $points,
                ],
                'status' => 'terbuka',
            ]);
        }
    }

    private function drain(Device $device, int $eventId, DeviceEventData $event): void
    {
        $raw = $event->raw;
        $before = $this->levelPct($device, (float) $raw['level_before_cm']);
        $after = $this->levelPct($device, (float) $raw['level_after_cm']);

        $card = $this->card((string) ($raw['card_uid'] ?? ''));
        $collector = $card?->holder_type === 'collector' ? User::find($card->holder_id) : null;

        // Drain tanpa penurunan level >= ambang = indikasi drain palsu.
        $this->anomalies->drainNoLevelDrop($device, $before, $after);

        // FR-62: pengangkutan sah = kartu collector aktif + tombol drain + level turun.
        // Tanpa kartu collector aktif atau tombol, tidak dihitung sebagai pickup.
        $buttonPressed = ($raw['button_pressed'] ?? false) === true;
        if (! $collector || ! $card->is_active || ! $buttonPressed) {
            $this->anomalies->open('DRAIN_UNAUTHORIZED', 'high', $device->id, null, [
                'seq' => $event->seq,
                'card_role' => $card?->holder_type,
                'card_active' => $card?->is_active,
                'button_pressed' => $buttonPressed,
                'level_before_pct' => $before,
                'level_after_pct' => $after,
            ]);

            return;
        }

        // FR-62: cocokkan dengan stop rencana pada hari yang sama (WIB).
        $stop = $this->pickups->matchRouteStop($device, $event->deviceTs);

        Pickup::create([
            'event_id' => $eventId,
            'device_id' => $device->id,
            'collector_id' => $collector?->id,
            'route_stop_id' => $stop?->id,
            'drained_at' => $event->deviceTs,
            'volume_l' => round(max(0, $before - $after) / 100 * (float) $device->tank_capacity_l, 2),
            'confirmed_by' => 'device',
        ]);

        $stop?->update(['status' => 'picked_up']);
    }

    private function card(string $uid): ?Card
    {
        return $uid === '' ? null : Card::query()->where('uid_hash', Card::hashUid($uid))->first();
    }

    private function levelPct(Device $device, float $levelCm): float
    {
        $height = (float) $device->tank_height_cm;

        if ($height <= 0) {
            return 0.0;
        }

        return round(max(0, min(100, ($height - $levelCm) / $height * 100)), 2);
    }
}
