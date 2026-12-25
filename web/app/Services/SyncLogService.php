<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceAuthFailure;
use App\Models\DeviceEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * FR-27: data halaman "Log Sync" per perangkat. Ringkasan memakai kolom
 * devices (last_seen_at, last_queue_len, duplicate_events, dll) + hitungan
 * device_events/device_auth_failures; daftar event bisa difilter
 * device/tanggal (received_at, WIB)/status/tipe.
 */
class SyncLogService
{
    /** @return array<string, mixed> */
    public function summary(Device $device): array
    {
        $counts = DeviceEvent::query()
            ->where('device_id', $device->id)
            ->selectRaw("count(*) filter (where ingest_status = 'accepted') as accepted_events")
            ->selectRaw("count(*) filter (where ingest_status = 'rejected') as rejected_events")
            ->first();

        $accepted = (int) ($counts->accepted_events ?? 0);
        $rejected = (int) ($counts->rejected_events ?? 0);

        return [
            'device_id' => $device->id,
            'device_code' => $device->code,
            'last_sync_at' => $device->last_seen_at?->toIso8601ZuluString(),
            'last_ip' => $device->last_ip,
            'firmware_version' => $device->firmware_version,
            'rssi_last' => $device->rssi_last,
            'queue_len' => $device->last_queue_len,
            'accepted_events' => $accepted,
            'duplicate_events' => (int) ($device->duplicate_events ?? 0),
            'rejected_events' => $rejected,
            'total_events' => $accepted + $rejected,
            'auth_failures' => DeviceAuthFailure::query()->where('device_id', $device->id)->count(),
        ];
    }

    /**
     * @param  array{device_id?: int|string|null, from?: string|null, to?: string|null, status?: string|null, type?: string|null}  $filters
     */
    public function events(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with(['device:id,code', 'deposit:id,event_id,reject_reason'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (DeviceEvent $event) {
                $rejected = $event->ingest_status === 'rejected';

                return [
                    'id' => $event->id,
                    'device_id' => $event->device_id,
                    'device_code' => $event->device?->code,
                    'seq' => $event->seq,
                    'type' => $event->type,
                    'device_ts' => $event->device_ts?->toIso8601ZuluString(),
                    'received_at' => $event->received_at?->toIso8601ZuluString(),
                    'status' => $event->ingest_status,
                    'reason' => $rejected ? 'INVALID_EVENT' : $event->deposit?->reject_reason,
                    'source' => $event->source,
                    'is_simulated' => (bool) $event->is_simulated,
                ];
            });
    }

    /** @return Collection<string, int> jumlah event per nilai $column (type atau ingest_status), untuk dropdown filter */
    public function counts(array $filters, string $column): Collection
    {
        return $this->query($filters)->toBase()->groupBy($column)->selectRaw("$column as nilai, count(*) as jumlah")->pluck('jumlah', 'nilai');
    }

    /** @return Builder<DeviceEvent> */
    private function query(array $filters): Builder
    {
        $tz = config('jelantahsync.timezone.display');

        return DeviceEvent::query()
            ->when(! empty($filters['device_id']), fn ($query) => $query->where('device_id', (int) $filters['device_id']))
            ->when(Carbon::canBeCreatedFromFormat($filters['from'] ?? null, 'Y-m-d'), fn ($query) => $query->where('received_at', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(Carbon::canBeCreatedFromFormat($filters['to'] ?? null, 'Y-m-d'), fn ($query) => $query->where('received_at', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()))
            ->when(in_array($filters['status'] ?? null, ['accepted', 'rejected'], true), fn ($query) => $query->where('ingest_status', $filters['status']))
            ->when(! empty($filters['type']), fn ($query) => $query->where('type', (string) $filters['type']));
    }
}
