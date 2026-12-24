<?php

namespace App\Services;

use App\Models\Sale;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * FR-90: laporan bulanan per SWK dan per pedagang. Liter terjual diatribusikan
 * ke SWK lewat rantai sale -> batch -> pickup -> device.
 */
class MonthlyReportService
{
    /** @return array<string, mixed> */
    /** @param list<int>|null $swkIds null = semua SWK */
    public function build(?CarbonInterface $month = null, ?array $swkIds = null): array
    {
        $tz = config('jelantahsync.timezone.display');
        $month ??= Carbon::now();
        $start = Carbon::parse($month)->timezone($tz)->startOfMonth()->utc();
        $end = Carbon::parse($month)->timezone($tz)->endOfMonth()->utc();
        $price = (float) config('jelantahsync.report.price_per_l');

        $perSwk = DB::table('deposits')
            ->join('devices', 'devices.id', '=', 'deposits.device_id')
            ->join('swk', 'swk.id', '=', 'devices.swk_id')
            ->leftJoin('device_events as e', 'e.id', '=', 'deposits.event_id')
            ->whereBetween('deposits.device_ts', [$start, $end])
            ->when($swkIds !== null, fn ($q) => $q->whereIn('devices.swk_id', $swkIds))
            ->groupBy('swk.id', 'swk.code', 'swk.name')
            ->selectRaw('swk.id as swk_id, swk.code as swk_code, swk.name as swk_name')
            ->selectRaw('coalesce(sum(deposits.volume_ml) filter (where deposits.accepted), 0) / 1000.0 as volume_l')
            ->selectRaw('count(distinct deposits.vendor_id) filter (where deposits.vendor_id is not null) as active_vendors')
            ->selectRaw('count(*) filter (where not deposits.accepted) as rejected_deposits')
            ->selectRaw("bool_or(coalesce(e.is_simulated, devices.source in ('simulator', 'wokwi'))) as is_simulated")
            ->orderBy('swk.code')
            ->get()
            ->keyBy('swk_id');

        $soldBySwk = $this->soldLitersBySwk($start, $end);
        if ($swkIds !== null) {
            $soldBySwk = array_intersect_key($soldBySwk, array_flip($swkIds));
        }

        $swkRows = $perSwk->map(function ($row) use ($soldBySwk, $price) {
            $volume = (float) $row->volume_l;

            return [
                'swk_id' => (int) $row->swk_id,
                'swk_code' => $row->swk_code,
                'swk_name' => $row->swk_name,
                'volume_l' => round($volume, 2),
                'volume_l_exact' => $volume, // untuk CSV: jumlah barisnya harus sama dengan total
                'is_simulated' => (bool) $row->is_simulated,
                'active_vendors' => (int) $row->active_vendors,
                'rejected_deposits' => (int) $row->rejected_deposits,
                'sold_l' => round((float) ($soldBySwk[$row->swk_id] ?? 0), 2),
                'estimated_value' => round($volume * $price, 2),
            ];
        })->values();

        $perVendor = DB::table('deposits')
            ->join('vendors', 'vendors.id', '=', 'deposits.vendor_id')
            ->join('swk', 'swk.id', '=', 'vendors.swk_id')
            ->whereBetween('deposits.device_ts', [$start, $end])
            ->whereNotNull('deposits.vendor_id')
            ->when($swkIds !== null, fn ($q) => $q->whereIn('vendors.swk_id', $swkIds))
            ->groupBy('vendors.id', 'vendors.code', 'vendors.name', 'swk.code')
            ->selectRaw('vendors.id as vendor_id, vendors.code as vendor_code, vendors.name as vendor_name, swk.code as swk_code')
            ->selectRaw('coalesce(sum(deposits.volume_ml) filter (where deposits.accepted), 0) / 1000.0 as volume_l')
            ->selectRaw('count(*) filter (where not deposits.accepted) as rejected_deposits')
            ->selectRaw('coalesce(sum(deposits.points) filter (where deposits.accepted), 0) as points')
            ->orderBy('vendors.code')
            ->get()
            ->map(fn ($row) => [
                'vendor_id' => (int) $row->vendor_id,
                'vendor_code' => $row->vendor_code,
                'vendor_name' => $row->vendor_name,
                'swk_code' => $row->swk_code,
                'volume_l' => round((float) $row->volume_l, 2),
                'rejected_deposits' => (int) $row->rejected_deposits,
                'points' => (int) $row->points,
            ])->values();

        return [
            'month' => $start->copy()->timezone($tz)->format('Y-m'),
            'start' => $start->toIso8601ZuluString(),
            'end' => $end->toIso8601ZuluString(),
            'price_per_l' => $price,
            'swk' => $swkRows->all(),
            'vendors' => $perVendor->all(),
            'totals' => [
                'volume_l' => round((float) $perSwk->sum(fn ($row) => (float) $row->volume_l), 2),
                'sold_l' => round(array_sum($soldBySwk), 2),
                'rejected_deposits' => (int) $perSwk->sum('rejected_deposits'),
                // Jumlah baris yang tampil (rupiah bulat), supaya sama dengan penjumlahan di Excel.
                'estimated_value' => (float) $swkRows->sum(fn ($row) => round($row['estimated_value'])),
            ],
        ];
    }

    /**
     * Angka kartu ringkasan, dengan batas bulan dan SWK yang sama seperti build().
     * traced_sold_l: setoran bulan ini yang pengangkutannya masuk batch terjual. Bukan sold_l, karena sold_l memakai
     * volume pengangkutan dan bisa memuat minyak bulan lain, jadi tidak bisa dibagi dengan liter setoran.
     *
     * @param  list<int>|null  $swkIds
     * @return array{days: list<array{date: string, volume_l: float}>, deposits: int, rejected: int, traced_sold_l: float}
     */
    public function summary(CarbonInterface $month, ?array $swkIds = null): array
    {
        $tz = config('jelantahsync.timezone.display');
        $start = Carbon::parse($month)->timezone($tz)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $perDay = DB::table('deposits')
            ->join('devices', 'devices.id', '=', 'deposits.device_id')
            ->whereBetween('deposits.device_ts', [$start->copy()->utc(), $end->copy()->utc()])
            ->when($swkIds !== null, fn ($q) => $q->whereIn('devices.swk_id', $swkIds))
            ->selectRaw('(deposits.device_ts at time zone ?)::date::text as hari', [$tz])
            ->selectRaw('coalesce(sum(deposits.volume_ml) filter (where deposits.accepted), 0) / 1000.0 as volume_l')
            ->selectRaw('count(*) as setoran, count(*) filter (where not deposits.accepted) as ditolak')
            // Pengangkutan pertama sesudah setoran, sama dengan jendela BatchService::chain().
            ->selectRaw('coalesce(sum(deposits.volume_ml) filter (where deposits.accepted and exists (
                select 1 from pickups p join batch_pickups bp on bp.pickup_id = p.id join sales s on s.batch_id = bp.batch_id
                where p.device_id = deposits.device_id and p.drained_at = (
                    select min(x.drained_at) from pickups x where x.device_id = deposits.device_id and x.drained_at >= deposits.device_ts))), 0) / 1000.0 as terjual_l')
            ->groupByRaw('1')
            ->get()
            ->keyBy('hari');

        $days = [];
        for ($d = $start->copy(), $last = $end->min(Carbon::now($tz)); $d->lte($last); $d->addDay()) {
            $days[] = ['date' => $d->toDateString(), 'volume_l' => round((float) ($perDay[$d->toDateString()]->volume_l ?? 0), 2)];
        }

        return [
            'days' => $days,
            'deposits' => (int) $perDay->sum('setoran'),
            'rejected' => (int) $perDay->sum('ditolak'),
            'traced_sold_l' => round((float) $perDay->sum(fn ($r) => (float) $r->terjual_l), 2),
        ];
    }

    /** @return array<int, float> liter terjual per swk_id */
    private function soldLitersBySwk(CarbonInterface $start, CarbonInterface $end): array
    {
        $sales = Sale::query()
            ->whereBetween('sold_at', [$start, $end])
            ->with('batch.pickups.device:id,swk_id')
            ->get();

        $perSwk = [];

        foreach ($sales as $sale) {
            foreach ($sale->batch?->pickups ?? [] as $pickup) {
                $swkId = $pickup->device?->swk_id;
                if ($swkId !== null) {
                    $perSwk[$swkId] = ($perSwk[$swkId] ?? 0) + (float) $pickup->volume_l;
                }
            }
        }

        return $perSwk;
    }
}
