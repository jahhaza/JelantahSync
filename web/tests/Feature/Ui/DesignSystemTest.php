<?php

use App\Livewire\Pages\SwkMetrics;
use App\Models\User;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

// Halaman yang belum dirombak. Hapus barisnya begitu halaman memakai komponen bersama; daftar ini harus habis.
const BELUM_DIROMBAK = [
    'anomalies/index', 'audit-logs/index', 'batches/index', 'batches/show', 'card/form', 'card/index', 'collector/home',
    'device/form', 'device/show', 'device/sync-log', 'offtakers/index', 'recommendations/index', 'reports/monthly',
    'routes/index', 'routes/show', 'swk/form', 'swk/index', 'vendors/form', 'vendors/index', 'vendors/show',
];

it('halaman yang sudah dirombak hanya memakai komponen dan skala design system', function () {
    $root = resource_path('views/livewire/pages');
    $checked = 0;
    foreach (\Illuminate\Support\Facades\File::allFiles($root) as $file) {
        $page = str_replace(['\\', '.blade.php'], ['/', ''], $file->getRelativePathname());
        if (in_array($page, BELUM_DIROMBAK, true) || str_starts_with($page, 'auth/')) {
            continue;
        }
        $html = $file->getContents();
        $checked++;

        expect(str_contains($html, '<x-page'))->toBeTrue($page);
        expect($html)
            // 4 ukuran teks: xs, sm, base, xl
            ->not->toMatch('/\btext-(lg|[2-9]xl|\[)/', $page)
            // jarak kelipatan 4 px, tanpa setengah langkah
            ->not->toMatch('/\b(p|m|gap|space)[trblxy]?(-[xy])?-(\d+\.5|5|7|9|10|11|\[)/', $page)
            ->not->toMatch('/<table|<select|font-mono|number_format|<button[^>]*class="btn/', $page);
    }
    expect($checked)->toBeGreaterThan(2);
});

it('semua gerak memakai satu durasi: bawaan 250 ms', function () {
    $files = [...\Illuminate\Support\Facades\File::allFiles(resource_path('views/components')), ...\Illuminate\Support\Facades\File::allFiles(resource_path('views/livewire')), new SplFileInfo(resource_path('css/app.css'))];
    foreach ($files as $file) {
        if (str_contains($file->getPathname(), 'welcome')) {
            continue;
        }
        preg_match_all('/duration[-.](\d+)/', file_get_contents($file->getPathname()), $m);
        expect(array_diff($m[1], ['250']))->toBe([], $file->getPathname());
    }
});

it('dropdown: select asli tetap terhubung ke Livewire, panel desktop memakai nilai yang sama', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $swk = \App\Models\Swk::orderBy('code')->firstOrFail();

    Livewire::actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail())->test(\App\Livewire\Pages\DeviceIndex::class)
        ->assertSeeHtml('wire:model.live="swk"')
        ->assertSeeHtml('popovertarget="pilih-swk"')
        ->assertSeeHtml('x-text="teks">Semua SWK</span>')
        ->set('swk', (string) $swk->id)
        ->assertSeeHtml('x-text="teks">'.e($swk->code.' '.$swk->name).'</span>');
});

it('format angka dan waktu seragam', function () {
    expect(Format::liter(1234.56))->toBe('1.234,6 L')
        ->and(Format::persen(3.39, 1))->toBe('3,4%')
        ->and(Format::persen(null))->toBe('-')
        ->and(Format::waktu(Carbon::parse('2026-12-23T18:49:00Z')))->toBe('24 Des 01.49')
        ->and(Format::waktu(null))->toBeNull()
        ->and(Format::minggu(Carbon::parse('2026-12-21')))->toBe('21–27 Des')
        ->and(Format::minggu(Carbon::parse('2026-12-28')))->toBe('28 Des–3 Jan');
});

it('metrik SWK bisa dicari dan disortir tanpa teks teknis', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);

    Livewire::actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail())->test(SwkMetrics::class)
        ->assertSee('Unduh CSV')->assertDontSee('swk_metrics_weekly')
        ->call('sortBy', 'liter')->call('sortBy', 'liter')
        ->assertViewHas('rows', fn ($r) => $r->isNotEmpty()
            && $r->pluck('urut.liter')->all() === $r->pluck('urut.liter')->sortDesc()->values()->all())
        ->set('search', 'tidak-ada-swk-ini')->assertSee('Tidak ada metrik yang cocok');
});

it('menu samping: badge anomali sesuai hak akses dan grup halaman aktif terbuka', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $operator = User::where('email', 'operator@jelantahsync.test')->firstOrFail();
    $milik = $operator->swks->pluck('id');
    $punya = \App\Models\Device::whereIn('swk_id', $milik)->firstOrFail();
    $lain = \App\Models\Device::whereNotIn('swk_id', $milik)->first();
    \App\Models\Anomaly::query()->update(['status' => 'selesai']);
    foreach (array_filter([$punya, $punya, $lain]) as $d) {
        \App\Models\Anomaly::create(['device_id' => $d->id, 'code' => 'SEQ_GAP', 'severity' => 'low', 'status' => 'terbuka', 'detail' => []]);
    }

    $this->actingAs($operator)->get('/metrics')->assertOk()
        ->assertSeeInOrder(['data-grup="Pengangkutan"', 'aria-expanded="false"', 'data-grup="Evaluasi"', 'aria-expanded="true"'], false)
        ->assertSee('Anomali, 2 terbuka')->assertDontSee('Audit Log');
    $this->actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail())->get('/metrics')
        ->assertSee('Anomali, '.\App\Models\Anomaly::open()->count().' terbuka')->assertSee('Audit Log');
});
