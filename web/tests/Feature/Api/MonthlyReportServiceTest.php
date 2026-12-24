<?php

use App\Models\Batch;
use App\Models\Deposit;
use App\Models\Offtaker;
use App\Models\Sale;
use App\Models\Vendor;
use App\Services\MonthlyReportService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('menyusun laporan bulanan per SWK dan pedagang sesuai query manual', function () {
    $this->seed(DemoSeeder::class);

    $report = app(MonthlyReportService::class)->build();
    $start = Carbon::now()->timezone(config('jelantahsync.timezone.display'))->startOfMonth()->utc();
    $end = Carbon::now()->timezone(config('jelantahsync.timezone.display'))->endOfMonth()->utc();

    $manual = DB::table('deposits')
        ->join('devices', 'devices.id', '=', 'deposits.device_id')
        ->whereBetween('deposits.device_ts', [$start, $end])
        ->groupBy('devices.swk_id')
        ->selectRaw('devices.swk_id')
        ->selectRaw('coalesce(sum(volume_ml) filter (where accepted), 0) / 1000.0 as volume_l')
        ->selectRaw('count(distinct vendor_id) filter (where vendor_id is not null) as active_vendors')
        ->selectRaw('count(*) filter (where not accepted) as rejected')
        ->get()
        ->keyBy('swk_id');

    expect($report['swk'])->toHaveCount($manual->count())
        ->and($report['price_per_l'])->toBe((float) config('jelantahsync.report.price_per_l'))
        ->and($report['totals']['volume_l'])->toBe(round($manual->sum('volume_l'), 2));

    foreach ($report['swk'] as $row) {
        $expected = $manual[$row['swk_id']];

        expect($row['volume_l'])->toBe(round((float) $expected->volume_l, 2))
            ->and($row['active_vendors'])->toBe((int) $expected->active_vendors)
            ->and($row['rejected_deposits'])->toBe((int) $expected->rejected)
            ->and($row['estimated_value'])->toBe(round((float) $expected->volume_l * $report['price_per_l'], 2));
    }

    $vendor = Vendor::query()->orderBy('code')->firstOrFail();
    $vendorRow = collect($report['vendors'])->firstWhere('vendor_id', $vendor->id);

    $manualVendor = Deposit::query()
        ->where('vendor_id', $vendor->id)
        ->whereBetween('device_ts', [$start, $end])
        ->get();

    expect($vendorRow['volume_l'])->toBe(round($manualVendor->where('accepted', true)->sum('volume_ml') / 1000, 2))
        ->and($vendorRow['rejected_deposits'])->toBe($manualVendor->where('accepted', false)->count())
        ->and($vendorRow['points'])->toBe((int) $manualVendor->where('accepted', true)->sum('points'))
        ->and($vendorRow['swk_code'])->toBe($vendor->swk->code);
});

it('mengatribusikan liter terjual ke SWK lewat rantai sale -> batch -> pickup', function () {
    $this->seed(DemoSeeder::class);

    $batch = Batch::query()->firstOrFail();
    $pickup = $batch->pickups()->with('device')->firstOrFail();
    $offtaker = Offtaker::query()->firstOrFail();

    Sale::create([
        'batch_id' => $batch->id,
        'offtaker_id' => $offtaker->id,
        'price_per_l' => 6000,
        'sold_at' => now(),
        'doc_no' => 'SALE-TEST',
    ]);

    $report = app(MonthlyReportService::class)->build();
    $row = collect($report['swk'])->firstWhere('swk_id', $pickup->device->swk_id);

    expect($row['sold_l'])->toBe(round((float) $pickup->volume_l, 2))
        ->and($report['totals']['sold_l'])->toBe(round((float) $pickup->volume_l, 2));
});

it('ringkasan: volume harian, setoran ditolak, dan liter terjual ditelusuri dari setoran bulan itu', function () {
    $this->travelTo(Carbon::parse('2026-11-20 12:00', 'Asia/Jakarta'));
    [$a, $b] = App\Models\Device::query()->orderBy('id')->take(2)->get()->all();
    $setor = fn ($device, string $wib, float $ml, bool $ok = true) => (new Deposit)->forceFill(['device_id' => $device->id, 'device_ts' => Carbon::parse($wib, 'Asia/Jakarta')->utc(), 'weight_g' => $ml, 'volume_ml' => $ml, 'accepted' => $ok])->save();
    $setor($a, '2026-10-31 23:30', 9000);   // bulan lalu, ikut terangkut 5 Nov
    $setor($a, '2026-11-01 00:30', 1000);   // masih 31 Okt menurut UTC
    $setor($a, '2026-11-03 10:00', 2000);
    $setor($a, '2026-11-03 11:00', 500, false);
    $setor($a, '2026-11-06 10:00', 4000);   // sesudah pengangkutan yang terjual
    $setor($b, '2026-11-03 10:00', 3000);   // mesin lain, belum diangkut
    // Volume pengangkutan sengaja jauh lebih besar dari setorannya, seperti di data simulasi.
    $pickup = App\Models\Pickup::create(['device_id' => $a->id, 'drained_at' => Carbon::parse('2026-11-05 08:00', 'Asia/Jakarta')->utc(), 'volume_l' => 99]);
    $batch = Batch::create(['code' => 'B-RINGKAS', 'volume_l' => 99, 'status' => 'open']);
    $batch->pickups()->attach($pickup->id);
    $hitung = fn (?array $swk = null) => app(MonthlyReportService::class)->summary(Carbon::parse('2026-11-01'), $swk);

    expect($hitung()['traced_sold_l'])->toBe(0.0);

    $offtaker = Offtaker::query()->first() ?? Offtaker::create(['name' => 'Uji']);
    Sale::create(['batch_id' => $batch->id, 'offtaker_id' => $offtaker->id, 'price_per_l' => 6000, 'sold_at' => now()]);
    $r = $hitung();
    $harian = array_column($r['days'], 'volume_l', 'date');

    expect($r['traced_sold_l'])->toBe(3.0)
        ->and([$r['deposits'], $r['rejected']])->toBe([5, 1])
        ->and($harian)->toHaveCount(20)
        ->and([$harian['2026-11-01'], $harian['2026-11-02'], $harian['2026-11-03'], $harian['2026-11-06']])->toBe([1.0, 0.0, 5.0, 4.0])
        ->and(array_sum($harian))->toBe(app(MonthlyReportService::class)->build(Carbon::parse('2026-11-01'))['totals']['volume_l'])
        ->and($hitung([$b->swk_id])['traced_sold_l'])->toBe(0.0)
        ->and($hitung([$b->swk_id])['deposits'])->toBe(1);
});
