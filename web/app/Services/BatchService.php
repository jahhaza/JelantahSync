<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Deposit;
use App\Models\Pickup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** FR-70/FR-71: batch pengangkutan + rantai batch -> pickup -> setoran -> pedagang. */
class BatchService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function createFromUnbatched(?string $code = null): Batch
    {
        $pickups = Pickup::query()
            ->whereNotIn('id', DB::table('batch_pickups')->select('pickup_id'))
            ->orderBy('drained_at')
            ->get();

        $batch = Batch::create([
            'code' => $code ?? 'BATCH-'.Carbon::now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'volume_l' => round((float) $pickups->sum('volume_l'), 2),
            'status' => 'open',
        ]);

        $batch->pickups()->attach($pickups->pluck('id')->all());

        $this->audit->record(auth()->user(), 'batch.created', $batch, [
            'code' => $batch->code,
            'volume_l' => (float) $batch->volume_l,
            'pickups_count' => $pickups->count(),
            'pickup_ids' => $pickups->pluck('id')->values()->all(),
        ]);

        return $batch->refresh();
    }

    /**
     * Rantai lengkap per pickup: mesin/SWK -> setoran accepted pada rentang
     * (drain sebelumnya eksklusif, drain ini inklusif] -> kode pedagang.
     *
     * @return list<array<string, mixed>>
     */
    public function chain(Batch $batch): array
    {
        return $batch->pickups()->with('device.swk')->get()->map(function (Pickup $pickup) {
            $previousDrain = Pickup::query()
                ->where('device_id', $pickup->device_id)
                ->where('drained_at', '<', $pickup->drained_at)
                ->max('drained_at');

            $since = $previousDrain !== null
                ? Carbon::parse($previousDrain)
                : $pickup->drained_at->copy()->subDays(30);

            $deposits = Deposit::query()
                ->where('device_id', $pickup->device_id)
                ->where('accepted', true)
                ->where('device_ts', '>', $since)
                ->where('device_ts', '<=', $pickup->drained_at)
                ->with('vendor')
                ->orderBy('device_ts')
                ->get();

            return [
                'pickup_id' => $pickup->id,
                'device_code' => $pickup->device->code,
                'swk_code' => $pickup->device->swk?->code,
                'drained_at' => $pickup->drained_at->toIso8601ZuluString(),
                'volume_l' => (float) $pickup->volume_l,
                'deposits_count' => $deposits->count(),
                'vendor_codes' => $deposits->pluck('vendor.code')->filter()->unique()->values()->all(),
            ];
        })->all();
    }
}
