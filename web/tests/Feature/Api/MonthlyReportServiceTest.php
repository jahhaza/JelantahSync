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
