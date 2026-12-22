<?php

namespace App\Services;

use App\Models\PointsLedger;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-52/53: saldo dan penukaran poin manual oleh Operator. Saldo tidak boleh
 * negatif, delta penukaran negatif, reason `redemption`, ref unik (dijaga
 * juga oleh partial unique index).
 */
class PointRedemptionService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function balance(Vendor $vendor): int
    {
        return (int) PointsLedger::query()->where('vendor_id', $vendor->id)->sum('delta');
    }

    public function redeem(Vendor $vendor, int $points, string $ref, ?User $actor = null, ?string $note = null): PointsLedger
    {
        $ref = trim($ref);

        if ($points < 1) {
            throw ValidationException::withMessages(['points' => 'Jumlah poin harus lebih dari 0.']);
        }

        if ($ref === '' || strlen($ref) > 64) {
            throw ValidationException::withMessages(['ref' => 'Ref penukaran wajib diisi (maks 64 karakter).']);
        }

        $actor ??= auth()->user();

        try {
            $ledger = DB::transaction(function () use ($vendor, $points, $ref, $note) {
                // Kunci vendor agar dua penukaran bersamaan tidak membuat saldo negatif.
                Vendor::query()->whereKey($vendor->id)->lockForUpdate()->firstOrFail();

                $balance = $this->balance($vendor);

                if ($points > $balance) {
                    throw ValidationException::withMessages([
                        'points' => "Saldo poin tidak cukup (tersedia {$balance}).",
                    ]);
                }

                if (PointsLedger::query()->where('reason', 'redemption')->where('ref', $ref)->exists()) {
                    throw ValidationException::withMessages(['ref' => 'Ref penukaran sudah dipakai.']);
                }

                return PointsLedger::create([
                    'vendor_id' => $vendor->id,
                    'delta' => -$points,
                    'reason' => 'redemption',
                    'ref' => $ref,
                ]);
            });
        } catch (QueryException $e) {
            // Balapan ref yang sama ditolak constraint unik.
            if (str_contains($e->getMessage(), 'points_ledger_redemption_ref_unique')) {
                throw ValidationException::withMessages(['ref' => 'Ref penukaran sudah dipakai.']);
            }

            throw $e;
        }

        $this->audit->record($actor, 'points.redeemed', $vendor, [
            'ledger_id' => $ledger->id,
            'points' => $points,
            'ref' => $ref,
            'balance_after' => $this->balance($vendor),
            'note' => $note,
        ]);

        return $ledger;
    }
}
