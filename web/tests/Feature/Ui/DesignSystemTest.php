<?php

use App\Livewire\Pages\SwkMetrics;
use App\Models\User;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('semua halaman hanya memakai komponen dan skala design system', function () {
    $root = resource_path('views/livewire/pages');
    $checked = 0;
    foreach (\Illuminate\Support\Facades\File::allFiles($root) as $file) {
        $page = str_replace(['\\', '.blade.php'], ['/', ''], $file->getRelativePathname());
        if (str_starts_with($page, 'auth/')) {
            continue;
        }
        $html = $file->getContents();
        $checked++;

        expect((bool) preg_match('/<x-(form-)?page/', $html))->toBeTrue($page);
        expect($html)
            // halaman hanya memakai xs, sm, base, lg; xl dan 2xl milik judul dan angka di komponen
            ->not->toMatch('/\btext-(xl|[2-9]xl|\[)/', $page)
            // jarak kelipatan 4 px, tanpa setengah langkah
            ->not->toMatch('/\b(p|m|gap|space)[trblxy]?(-[xy])?-(\d+\.5|5|7|9|10|11|\[)/', $page)
            ->not->toMatch('/<table|<select|font-mono|number_format|<button[^>]*class="btn/', $page);
    }
    expect($checked)->toBeGreaterThan(20);
});

it('aksen kuning sama dengan logo dan hanya dipakai di komponen bersama', function () {
    expect(file_get_contents(base_path('tailwind.config.js')))->toContain("aksen: '#E9B44C'")
        ->and(file_get_contents(public_path('logo/'.collect(scandir(public_path('logo')))->first(fn ($f) => str_ends_with($f, '.svg')))))->toContain('#E9B44C');
    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views/livewire')) as $file) {
        expect($file->getContents())->not->toContain('aksen', $file->getRelativePathname());
    }
});

it('teks kecil tetap terbaca: tanpa bobot 600 di bawah 16 px, tanpa ukuran di bawah 14 px', function () {
    // Barlow 600 di 15 px pada layar skala 125%: titik huruf i menyatu, "Anomali" terbaca "Anomall". Pakai text-kuat.
    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $file) {
        expect($file->getContents())->not->toContain('font-semibold', $file->getRelativePathname());
    }
    preg_match_all("/\['([\d.]+)px'/", file_get_contents(base_path('tailwind.config.js')), $m);
    expect($m[1])->not->toBeEmpty()->and((float) min($m[1]))->toBeGreaterThanOrEqual(14.0);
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

it('dropdown: select asli tetap terhubung ke Livewire, panelnya memakai nilai yang sama', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $swk = \App\Models\Swk::orderBy('code')->firstOrFail();

    Livewire::actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail())->test(\App\Livewire\Pages\DeviceIndex::class)
        ->assertSeeHtml('wire:model.live="swk"')
        ->assertSeeHtml('popovertarget="pilih-swk"')
        ->assertSeeHtml('x-text="teks">Semua ('.\App\Models\Device::count().')</span>')
        ->set('swk', (string) $swk->id)
        ->assertSeeHtml('x-text="teks">'.e($swk->code.' '.$swk->name).' (');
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

it('tiap event berhasil punya kabar di layar, dan halaman galat berbahasa Indonesia', function () {
    $dikirim = [];
    foreach (glob(app_path('Livewire/Pages/*.php')) as $file) {
        preg_match_all("/dispatch\('([a-z-]+)'\)/", file_get_contents($file), $m);
        array_push($dikirim, ...$m[1]);
    }
    expect(array_diff($dikirim, array_keys(__('label.success'))))->toBe([]);

    $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
});

// Gelombang logo di menu dan bilah atas HP, dan id potongannya tidak boleh kembar.
it('logo menu mengalir, logo login diam', function () {
    $this->get('/login')->assertOk()->assertDontSee('logo-arus');
    $html = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->getContent();
    preg_match_all('/ id="((?:tetes|gelombang)-[^"]+)"/', $html, $id);
    expect(substr_count($html, 'class="logo-arus'))->toBe(2)->and($id[1])->toBe(array_unique($id[1]))->toContain('tetes-menu', 'tetes-atas');
});

it('halaman tidak menulis demo, simulasi, atau asumsi', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $this->actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail());
    $id = fn (string $tabel) => \Illuminate\Support\Facades\DB::table($tabel)->min('id');
    foreach (['dashboard', 'devices', 'devices/create', "devices/{$id('devices')}", "devices/{$id('devices')}/sync-log", 'anomalies', 'routes', "routes/{$id('routes')}", 'batches', "batches/{$id('batches')}", 'offtakers', 'swk', "swk/{$id('swk')}/edit", 'vendors', "vendors/{$id('vendors')}", 'cards', 'reports/monthly', 'metrics', 'recommendations', 'audit-logs'] as $url) {
        // Yang dibaca pengguna saja: tanpa skrip, atribut, dan komentar.
        $teks = strip_tags(preg_replace('~<(script|style)\b.*?</\1>~s', '', $this->get("/$url")->assertOk()->getContent()));
        expect($teks)->not->toMatch('/\bdemo\b|simulasi|asumsi|dummy|placeholder|bukan hasil|\bPT .*contoh/i', $url);
    }
});

it('konfirmasi memakai dialog bersama dengan akibat dan nama aksinya', function () {
    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $file) {
        $html = $file->getContents();
        expect($html)->not->toContain('wire:confirm', $file->getRelativePathname());
        expect(substr_count($html, 'data-yakin="'))->toBe(substr_count($html, 'data-yakin-isi="'), $file->getRelativePathname())
            ->toBe(substr_count($html, 'data-yakin-tombol="'), $file->getRelativePathname());
    }
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('id="konfirmasi"', false);
});

it('pesan galat dropdown terhubung ke isiannya', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    Livewire::actingAs(User::where('email', 'admin@jelantahsync.test')->firstOrFail())->test(\App\Livewire\Pages\VendorForm::class)
        ->assertSeeHtml('aria-invalid="false"')
        ->call('save')->assertHasErrors('swk_id')
        ->assertSeeHtml('aria-describedby="swk_id-petunjuk swk_id-galat" aria-invalid="true"')
        ->assertSeeHtml('id="swk_id-galat"');
});
