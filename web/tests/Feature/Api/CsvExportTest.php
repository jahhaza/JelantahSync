<?php

use App\Http\Controllers\Web\ExportController;
use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Swk;
use App\Models\Vendor;
use App\Services\CsvExportService;
use App\Services\MonthlyReportService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
    $this->seed(DemoSeeder::class);

    Route::middleware(['web'])->get('/_test/export/{dataset}', ExportController::class);
});

it('mengamankan sel CSV dari formula injection', function () {
    $csv = app(CsvExportService::class);

    expect($csv->cell('=cmd|"/c calc"!A1'))->toBe("'=cmd|\"/c calc\"!A1")
        ->and($csv->cell('+SUM(A1)'))->toBe("'+SUM(A1)")
        ->and($csv->cell('-1+2'))->toBe("'-1+2")
        ->and($csv->cell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and($csv->cell("\tTAB"))->toBe("'\tTAB")
        ->and($csv->cell(' =1+1'))->toBe("' =1+1")
        ->and($csv->cell(-5))->toBe(-5)
        ->and($csv->cell(null))->toBe('')
        ->and($csv->cell(true))->toBe('1');
});

it('mengalirkan CSV setoran, anomali, laporan bulanan, dan metrik SWK dengan header aman', function () {
    $csv = app(CsvExportService::class);

    $deposits = iterator_to_array($csv->rows('deposits'), false);
    expect($deposits[0])->toBe(['id', 'device_code', 'swk_code', 'vendor_code', 'device_ts_wib', 'weight_g', 'volume_ml', 'density', 'water_detected', 'accepted', 'reject_reason', 'points'])
        ->and($deposits)->toHaveCount(Deposit::query()->count() + 1);

    $filtered = iterator_to_array($csv->rows('deposits', ['accepted' => '0']), false);
    expect($filtered)->toHaveCount(Deposit::query()->where('accepted', false)->count() + 1);

    $anomalies = iterator_to_array($csv->rows('anomalies'), false);
    expect($anomalies)->toHaveCount(Anomaly::query()->count() + 1)
        ->and($anomalies[0])->toContain('code', 'severity', 'status', 'detail_json');

    $monthly = iterator_to_array($csv->rows('monthly-report'), false);
    $report = app(MonthlyReportService::class)->build(Carbon::now());
    expect($monthly)->toHaveCount(count($report['swk']) + 1)
        ->and($monthly[1][1])->toBe($report['swk'][0]['swk_code'])
        ->and($monthly[1][3])->toBe($report['swk'][0]['volume_l']);

    $metrics = iterator_to_array($csv->rows('swk-metrics'), false);
    expect(count($metrics))->toBeGreaterThan(1)
        ->and($metrics[0])->toContain('week', 'reject_rate', 'anomaly_count');

    $response = $this->get('/_test/export/anomalies?status=terbuka');
    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->headers->get('Content-Disposition'))->toContain('.csv');
});

it('menolak dataset tak dikenal dan meng-escape kode berbahaya saat unduh', function () {
    expect(fn () => app(CsvExportService::class)->download('rahasia'))->toThrow(InvalidArgumentException::class);

    $this->get('/_test/export/rahasia')->assertNotFound();

    // Vendor dengan kode berawalan '=' dan satu setoran -> harus di-escape di CSV.
    $swk = Swk::query()->firstOrFail();
    $vendor = Vendor::create([
        'code' => '=HYPERLINK("http://evil")',
        'swk_id' => $swk->id,
        'is_active' => true,
    ]);
    Deposit::create([
        'device_id' => jsDevice()->id,
        'vendor_id' => $vendor->id,
        'device_ts' => now(),
        'weight_g' => 1000,
        'volume_ml' => 1000,
        'accepted' => true,
        'points' => 10,
    ]);

    $content = $this->get('/_test/export/deposits?vendor_id='.$vendor->id)->assertOk()->streamedContent();

    expect($content)->toContain("'=HYPERLINK");
});
