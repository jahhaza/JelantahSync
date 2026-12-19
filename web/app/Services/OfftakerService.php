<?php

namespace App\Services;

use App\Models\Offtaker;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * FR-16/FR-72: master offtaker (nama, harga beli per liter, koordinat opsional).
 * Perubahan dicatat AuditObserver saat pengguna login.
 */
class OfftakerService
{
    /** @return Collection<int, Offtaker> */
    public function list(): Collection
    {
        return Offtaker::query()->orderBy('name')->get();
    }

    public function create(string $name, ?float $pricePerL = null, ?float $lat = null, ?float $lng = null): Offtaker
    {
        $this->validate([
            'name' => $name,
            'price_per_l' => $pricePerL,
            'lat' => $lat,
            'lng' => $lng,
        ]);

        $offtaker = Offtaker::create(['name' => $name, 'price_per_l' => $pricePerL]);

        $this->storeLocation($offtaker, $lat, $lng);

        return $offtaker->refresh();
    }

    /** @param array{name?: string, price_per_l?: float|null, lat?: float|null, lng?: float|null} $data */
    public function update(Offtaker $offtaker, array $data): Offtaker
    {
        $payload = [
            'name' => $data['name'] ?? $offtaker->name,
            'price_per_l' => array_key_exists('price_per_l', $data) ? $data['price_per_l'] : $offtaker->price_per_l,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
        ];

        $this->validate($payload);

        $offtaker->update([
            'name' => $payload['name'],
            'price_per_l' => $payload['price_per_l'],
        ]);

        $this->storeLocation($offtaker, $payload['lat'], $payload['lng']);

        return $offtaker->refresh();
    }

    public function delete(Offtaker $offtaker): void
    {
        if ($offtaker->sales()->exists()) {
            throw ValidationException::withMessages([
                'offtaker' => 'Offtaker sudah dipakai penjualan dan tidak bisa dihapus.',
            ]);
        }

        $offtaker->delete();
    }

    /** @param array<string, mixed> $data */
    private function validate(array $data): void
    {
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'price_per_l' => 'nullable|numeric|min:0',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        if (($data['lat'] === null) !== ($data['lng'] === null)) {
            $validator->after(fn ($validator) => $validator->errors()->add('lat', 'Latitude dan longitude harus diisi bersamaan.'));
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    private function storeLocation(Offtaker $offtaker, ?float $lat, ?float $lng): void
    {
        if ($lat === null || $lng === null) {
            return;
        }

        DB::statement(
            'UPDATE offtakers SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
            [$lng, $lat, $offtaker->id],
        );
    }
}
