<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
});

it('admin dan operator mengunduh CSV dataset, collector ditolak', function () {
    $admin = p1User('admin@jelantahsync.test');

    foreach (['deposits', 'anomalies', 'monthly-report', 'swk-metrics'] as $dataset) {
        $res = actingAs($admin)->get('/exports/'.$dataset)->assertStatus(200);
        expect($res->headers->get('content-type'))->toContain('text/csv');
        expect($res->streamedContent())->toContain("\n");
    }

    $op = p1User('operator@jelantahsync.test');
    $res = actingAs($op)->get('/exports/swk-metrics')->assertStatus(200);
    expect($res->streamedContent())->toContain('Kode SWK');

    actingAs($op)->get('/exports/tidak-ada')->assertStatus(404);
    actingAs(p1User('collector@jelantahsync.test'))->get('/exports/deposits')->assertStatus(403);
});

it('halaman laporan/metrik/anomali/dashboard punya tombol ekspor CSV', function () {
    $admin = p1User('admin@jelantahsync.test');

    actingAs($admin)->get('/reports/monthly')->assertStatus(200)->assertSee('/exports/monthly-report', false);
    actingAs($admin)->get('/metrics')->assertStatus(200)->assertSee('/exports/swk-metrics', false);
    actingAs($admin)->get('/anomalies')->assertStatus(200)->assertSee('/exports/anomalies', false);
    actingAs($admin)->get('/dashboard')->assertStatus(200)->assertSee('/exports/deposits', false);
});
