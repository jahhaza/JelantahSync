<?php

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Offtaker;
use App\Models\Sale;
use App\Models\User;
use App\Services\BatchSaleService;
use App\Services\OfftakerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('mengelola master offtaker: buat, ubah, daftar, hapus, validasi', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $this->actingAs($admin);

    $service = app(OfftakerService::class);
    $offtaker = $service->create('UCO Baru', 6200, -7.25, 112.75);

    $coords = DB::selectOne('SELECT ST_Y(location::geometry) AS lat, ST_X(location::geometry) AS lng FROM offtakers WHERE id = ?', [$offtaker->id]);
    expect($offtaker->name)->toBe('UCO Baru')
        ->and((float) $coords->lat)->toBe(-7.25)
        ->and((float) $coords->lng)->toBe(112.75)
        ->and($service->list()->pluck('name'))->toContain('UCO Baru');

    $updated = $service->update($offtaker, ['name' => 'UCO Baru 2', 'price_per_l' => 6500]);
    expect($updated->name)->toBe('UCO Baru 2')
        ->and((float) $updated->price_per_l)->toBe(6500.0);

    expect(AuditLog::query()->where('action', 'offtaker.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'offtaker.updated')->count())->toBe(1);

    expect(fn () => $service->create('', -1))->toThrow(ValidationException::class);

    $service->delete($offtaker);
    expect(Offtaker::query()->whereKey($offtaker->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'offtaker.deleted')->count())->toBe(1);
});

it('mencatat penjualan batch ke offtaker dan mencegah penjualan ganda', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $offtaker = Offtaker::query()->firstOrFail();
    $batch = Batch::create(['code' => 'BATCH-JUAL-1', 'volume_l' => 28, 'status' => 'open']);
    $soldAt = Carbon::parse('2026-12-19 10:00', config('jelantahsync.timezone.display'));

    $sale = app(BatchSaleService::class)->sell($batch, $offtaker, 6500, $soldAt, 'INV-001', $admin);

    expect($sale->batch_id)->toBe($batch->id)
        ->and($sale->offtaker_id)->toBe($offtaker->id)
        ->and((float) $sale->price_per_l)->toBe(6500.0)
        ->and($sale->doc_no)->toBe('INV-001')
        ->and($sale->sold_at->utc()->toDateTimeString())->toBe('2026-12-19 03:00:00')
        ->and($batch->refresh()->status)->toBe('sold')
        ->and(Sale::query()->where('batch_id', $batch->id)->count())->toBe(1);

    $audit = AuditLog::query()->where('action', 'batch.sold')->firstOrFail();
    expect($audit->user_id)->toBe($admin->id)
        ->and($audit->detail['sale_id'])->toBe($sale->id)
        ->and((float) $audit->detail['price_per_l'])->toBe(6500.0)
        ->and($audit->detail['doc_no'])->toBe('INV-001');

    expect(fn () => app(BatchSaleService::class)->sell($batch, $offtaker, 7000))
        ->toThrow(ValidationException::class);

    // Batch berstatus sold juga ditolak walau baris sales dihapus.
    $batch->update(['status' => 'sold']);
    expect(fn () => app(BatchSaleService::class)->sell($batch, $offtaker, 7000))
        ->toThrow(ValidationException::class);

    // Offtaker yang sudah dipakai penjualan tidak bisa dihapus.
    expect(fn () => app(OfftakerService::class)->delete($offtaker))
        ->toThrow(ValidationException::class);

    // Constraint DB menjaga satu penjualan per batch (di akhir agar transaksi
    // test tidak ter-abort sebelum assertion lain).
    expect(fn () => Sale::create([
        'batch_id' => $batch->id,
        'offtaker_id' => $offtaker->id,
        'price_per_l' => 7000,
        'sold_at' => now(),
    ]))->toThrow(\Illuminate\Database\QueryException::class);
});

it('memvalidasi harga penjualan dan membatasi aksi ke admin', function () {
    $batch = Batch::create(['code' => 'BATCH-JUAL-2', 'volume_l' => 10, 'status' => 'open']);
    $offtaker = Offtaker::query()->firstOrFail();
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $collector = User::query()->where('role', 'collector')->firstOrFail();

    expect(fn () => app(BatchSaleService::class)->sell($batch, $offtaker, 0))
        ->toThrow(ValidationException::class);

    expect($admin->can('sell', $batch))->toBeTrue()
        ->and($operator->can('sell', $batch))->toBeFalse()
        ->and($collector->can('sell', $batch))->toBeFalse()
        ->and($admin->can('create', Offtaker::class))->toBeTrue()
        ->and($operator->can('create', Offtaker::class))->toBeFalse();
});
