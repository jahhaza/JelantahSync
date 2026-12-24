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
    $this->actingAs(\App\Models\User::query()->where('role', 'admin')->firstOrFail());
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
        ->and($csv->cell(true))->toBe('Ya')
        ->and($csv->cell(1234567.5))->toBe('1234567,5')
        ->and($csv->cell(153.81242))->toBe('153,81242')
        ->and($csv->cell(120.0))->toBe('120')
        ->and($csv->cell(-0.25))->toBe('-0,25');
});

it('mengalirkan CSV setoran, anomali, laporan bulanan, dan metrik SWK dengan header aman', function () {
    $csv = app(CsvExportService::class);

    $deposits = iterator_to_array($csv->rows('deposits'), false);
    expect($deposits[0])->toBe(['ID', 'Kode mesin', 'Kode SWK', 'Kode pedagang', 'Waktu setoran (WIB)', 'Berat (gram)', 'Volume (mL)', 'Massa jenis (g/mL)', 'Air terdeteksi', 'Diterima', 'Alasan ditolak', 'Poin', 'Jenis data'])
        ->and($deposits)->toHaveCount(Deposit::query()->count() + 1);

    $filtered = iterator_to_array($csv->rows('deposits', ['accepted' => '0']), false);
    expect($filtered)->toHaveCount(Deposit::query()->where('accepted', false)->count() + 1);

    $anomalies = iterator_to_array($csv->rows('anomalies'), false);
    expect($anomalies)->toHaveCount(Anomaly::query()->count() + 1)
        ->and($anomalies[0])->toBe(['ID', 'Jenis anomali', 'Tingkat', 'Status', 'Kode mesin', 'Kode pedagang', 'Waktu tercatat (WIB)', 'Waktu ditinjau (WIB)', 'Keterangan', 'Jenis data']);

    $monthly = iterator_to_array($csv->rows('monthly-report'), false);
    $report = app(MonthlyReportService::class)->build(Carbon::now());
    expect($monthly)->toHaveCount(count($report['swk']) + 1)
        ->and($monthly[1][1])->toBe($report['swk'][0]['swk_code'])
        ->and($monthly[1][3])->toBe($report['swk'][0]['volume_l_exact']);

    $metrics = iterator_to_array($csv->rows('swk-metrics'), false);
    expect(count($metrics))->toBeGreaterThan(1)
        ->and($metrics[0])->toBe(['Kode SWK', 'Nama SWK', 'Minggu mulai', 'Pedagang aktif', 'Volume (liter)', 'Setoran ditolak (%)', 'Jumlah anomali', 'Jenis data']);

    $response = $this->get('/_test/export/anomalies?status=terbuka');
    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->headers->get('Content-Disposition'))->toContain('.csv');
});

it('laporan bulanan siap dibuka di Excel dan jumlahnya sama dengan total di layar', function () {
    $this->travelTo(Carbon::parse('2026-12-20 12:00', 'Asia/Jakarta'));
    $devices = \App\Models\Device::query()->with('swk')->orderBy('id')->take(4)->get();
    foreach ($devices as $i => $device) {
        foreach ([333.33, 1234.56, 777.77 + $i] as $ml) {
            Deposit::create(['device_id' => $device->id, 'device_ts' => '2026-12-10 03:00:00+00', 'weight_g' => 900, 'volume_ml' => $ml, 'accepted' => true, 'points' => 9]);
        }
    }
    // SWK terakhir seluruhnya perangkat asli.
    $devices[3]->update(['source' => 'physical']);
    Deposit::query()->where('device_id', $devices[3]->id)->whereNotNull('event_id')->delete();
    $devices[1]->swk->update(['name' => 'SWK Ketabang; Kali "Baru" é']);

    $res = $this->get('/exports/monthly-report?month=2026-12')->assertOk();
    $isi = $res->streamedContent();
    expect($res->headers->get('Content-Disposition'))->toContain('laporan-bulanan-2026-12-SIMULASI.csv')
        ->and(substr($isi, 0, 3))->toBe("\xEF\xBB\xBF");

    $baris = array_map(fn ($l) => str_getcsv($l, ';', '"', ''), explode("\n", trim(substr($isi, 3))));
    expect($baris[0])->toBe(['Bulan', 'Kode SWK', 'Nama SWK', 'Terkumpul (liter)', 'Pedagang aktif', 'Setoran ditolak', 'Terjual (liter)', 'Estimasi nilai (Rp)', 'Harga acuan (Rp/liter)', 'Jenis data']);
    $data = collect(array_slice($baris, 1));
    $angka = fn (int $kolom) => $data->sum(fn ($b) => (float) str_replace(',', '.', $b[$kolom]));

    $layar = \Livewire\Livewire::test(\App\Livewire\Pages\MonthlyReport::class)->set('month', '2026-12')->get('report')['totals'];
    expect(round($angka(3), 2))->toBe($layar['volume_l'])
        ->and($angka(5))->toBe((float) $layar['rejected_deposits'])
        ->and(round($angka(6), 2))->toBe($layar['sold_l'])
        ->and($angka(7))->toBe($layar['estimated_value'])
        ->and($data->pluck(0)->unique()->all())->toBe(['Desember 2026'])
        ->and($data->pluck(8)->unique()->all())->toBe(['6000'])
        ->and($data->pluck(2)->all())->toContain('SWK Ketabang; Kali "Baru" é');

    $data->each(fn ($b) => expect($b[3])->toMatch('/^\d+(,\d+)?$/')->and($b[7])->toMatch('/^\d+$/'));
    $jenis = $data->pluck(9, 1);
    expect($jenis[$devices[0]->swk->code])->toBe('SIMULASI')
        ->and($jenis[$devices[3]->swk->code])->toBe('NYATA');

    // Bulan tanpa data tidak diberi label simulasi.
    expect($this->get('/exports/monthly-report?month=2020-01')->assertOk()->headers->get('Content-Disposition'))->toContain('laporan-bulanan-2020-01.csv');
    foreach (['deposits' => 'setoran-2026-12-20', 'swk-metrics' => 'metrik-swk-2026-12-20'] as $dataset => $nama) {
        expect($this->get("/exports/{$dataset}")->headers->get('Content-Disposition'))->toContain($nama)->toContain('-SIMULASI.csv');
    }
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

// Review PR #1 F3: operator hanya boleh mengekspor SWK miliknya.
it('membatasi ekspor dan laporan bulanan operator ke SWK miliknya', function () {
    $operator = \App\Models\User::query()->where('email', 'operator@jelantahsync.test')->firstOrFail();
    $operator->forceFill(['email_verified_at' => now()])->save();
    $own = $operator->swks()->pluck('code')->all();
    $this->actingAs($operator);

    foreach (['deposits' => 2, 'monthly-report' => 1, 'swk-metrics' => 0] as $dataset => $swkCol) {
        $lines = array_map(fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", $this->get("/exports/{$dataset}")->assertOk()->streamedContent())));
        expect(count($lines[0]))->toBeGreaterThan(5);
        $codes = array_unique(array_column(array_slice($lines, 1), $swkCol));

        expect(array_diff($codes, $own))->toBe([], "{$dataset} bocor ke SWK lain");
    }

    $allowed = \App\Models\Device::query()->whereIn('swk_id', $operator->swks()->pluck('swk.id'))->pluck('code')->all();
    $anomalyLines = array_map(fn ($l) => str_getcsv($l, ';'), array_filter(explode("\n", $this->get('/exports/anomalies')->streamedContent())));
    foreach (array_slice($anomalyLines, 1) as $row) {
        expect($row[4] === '' || in_array($row[4], $allowed, true))->toBeTrue();
    }

    expect(\Livewire\Livewire::test(\App\Livewire\Pages\MonthlyReport::class)->get('report')['swk'])
        ->each(fn ($row) => $row->swk_code->toBeIn($own));
});
