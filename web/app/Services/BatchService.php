<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Pickup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** FR-70/FR-71: batch pengangkutan + rantai batch -> pickup -> setoran -> pedagang. */
class BatchService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /** Gabungkan semua pengangkutan yang belum dibatch. Yang kedua dari dua permintaan serentak menunggu, lalu tidak kebagian apa-apa. */
    public function createFromUnbatched(?string $code = null): Batch
    {
        return DB::transaction(function () use ($code) {
            DB::statement('LOCK TABLE batch_pickups IN SHARE ROW EXCLUSIVE MODE');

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
        });
    }

    /**
     * Rantai lengkap per pickup: mesin/SWK -> setoran accepted pada rentang
     * (drain sebelumnya eksklusif, drain ini inklusif] -> kode pedagang.
     *
     * @return list<array<string, mixed>>
     */
    public function chain(Batch $batch): array
    {
        // Satu query untuk semua pengangkutan; satu query per pengangkutan terlalu lambat untuk batch besar.
        $rentang = $batch->pickups()->getQuery()->select('pickups.id', 'pickups.device_id', 'pickups.drained_at')
            ->selectRaw("coalesce((select max(x.drained_at) from pickups x where x.device_id = pickups.device_id and x.drained_at < pickups.drained_at), pickups.drained_at - interval '30 days') as sejak")
            ->toBase();
        $setoran = DB::query()->fromSub($rentang, 'p')
            ->join('deposits as d', fn ($join) => $join->on('d.device_id', '=', 'p.device_id')
                ->on('d.device_ts', '>', 'p.sejak')->on('d.device_ts', '<=', 'p.drained_at')
                ->where('d.accepted', true))
            ->leftJoin('vendors as v', 'v.id', '=', 'd.vendor_id')
            ->orderBy('d.device_ts')
            ->get(['p.id', 'v.code'])
            ->groupBy('id');

        return $batch->pickups()->with('device.swk')->get()->map(function (Pickup $pickup) use ($setoran) {
            $deposits = $setoran->get($pickup->id, collect());

            return [
                'pickup_id' => $pickup->id,
                'device_code' => $pickup->device->code,
                'swk_code' => $pickup->device->swk?->code,
                'drained_at' => $pickup->drained_at->toIso8601ZuluString(),
                'volume_l' => (float) $pickup->volume_l,
                'deposits_count' => $deposits->count(),
                'vendor_codes' => $deposits->pluck('code')->filter()->unique()->values()->all(),
            ];
        })->all();
    }
}
