<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Offtaker;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-72: catat penjualan batch ke offtaker. Satu batch hanya sekali dijual;
 * status batch berubah `open` -> `sold`.
 */
class BatchSaleService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function sell(
        Batch $batch,
        Offtaker $offtaker,
        float $pricePerL,
        ?CarbonInterface $soldAt = null,
        ?string $docNo = null,
        ?User $actor = null,
    ): Sale {
        $docNo = $docNo !== null ? trim($docNo) : null;
        $docNo = $docNo === '' ? null : $docNo;

        if ($pricePerL <= 0) {
            throw ValidationException::withMessages(['price_per_l' => 'Harga per liter harus lebih dari 0.']);
        }

        if ($docNo !== null && strlen($docNo) > 64) {
            throw ValidationException::withMessages(['doc_no' => 'Nomor dokumen maksimal 64 karakter.']);
        }

        $soldAt = Carbon::instance($soldAt ?? Carbon::now())->utc();
        $actor ??= auth()->user();

        try {
            $sale = DB::transaction(function () use ($batch, $offtaker, $pricePerL, $soldAt, $docNo) {
                $locked = Batch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'open' || Sale::query()->where('batch_id', $locked->id)->exists()) {
                    throw ValidationException::withMessages(['batch' => 'Batch sudah dijual.']);
                }

                $sale = Sale::create([
                    'batch_id' => $locked->id,
                    'offtaker_id' => $offtaker->id,
                    'price_per_l' => $pricePerL,
                    'sold_at' => $soldAt,
                    'doc_no' => $docNo,
                ]);

                $locked->update(['status' => 'sold']);

                return $sale;
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'sales_batch_id_unique')) {
                throw ValidationException::withMessages(['batch' => 'Batch sudah dijual.']);
            }

            throw $e;
        }

        $batch->refresh();

        $this->audit->record($actor, 'batch.sold', $batch, [
            'sale_id' => $sale->id,
            'offtaker_id' => $offtaker->id,
            'price_per_l' => $pricePerL,
            'sold_at' => $soldAt->toIso8601ZuluString(),
            'doc_no' => $docNo,
            'volume_l' => (float) $batch->volume_l,
        ]);

        return $sale;
    }
}
