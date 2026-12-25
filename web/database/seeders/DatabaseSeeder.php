<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Device;
use App\Models\Offtaker;
use App\Models\PointsRule;
use App\Models\Swk;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data awal MVP: 48 SWK (lokasi peta, lapak ASUMSI), 1 device per SWK, akun demo, aturan poin,
 * offtaker, pedagang + kartu contoh. Aman dijalankan berulang.
 */
class DatabaseSeeder extends Seeder
{
    private const FOOD_TYPES = ['Nasi', 'Mie', 'Sate', 'Minuman', 'Jajanan', 'Seafood'];

    public function run(): void
    {
        if (Swk::query()->exists()) {
            return;
        }

        $foodTypes = self::FOOD_TYPES;
        $nonProduction = ! app()->isProduction();

        $swks = $this->seedSwk();
        $devices = [];

        foreach ($swks as $index => $swk) {
            $number = $index + 1;
            $code = sprintf('JS-%s', $swk->code);

            $secret = ($nonProduction && $number === 1)
                ? 'test-secret-JS-SWK-001' // docs/test-vectors/hmac.json
                : Str::random(40);

            $devices[] = Device::create([
                'code' => $code,
                'swk_id' => $swk->id,
                'source' => 'simulator',
                'protocol' => 'esp-node-v1',
                'tank_capacity_l' => config('jelantahsync.tank.capacity_l'),
                'tank_height_cm' => config('jelantahsync.tank.height_cm'),
                'secret_encrypted' => $secret,
                'status' => 'active',
                'config_version' => 1,
            ]);

            $vendor = Vendor::create([
                'code' => sprintf('PDG-%s', $swk->code),
                'swk_id' => $swk->id,
                'stall_no' => 'A-01',
                'food_type' => $foodTypes[$index % count($foodTypes)],
                'name' => null,
                'is_active' => true,
            ]);

            $uid = sprintf('04A1%04X', $number);
            // Seed tidak perlu menaikkan config_version semua device.
            Card::withoutEvents(fn () => Card::create([
                'uid' => $uid,
                'uid_hash' => Card::hashUid($uid),
                'holder_type' => 'vendor',
                'holder_id' => $vendor->id,
                'is_active' => true,
            ]));
        }

        $admin = User::create([
            'name' => 'Admin DISKOP',
            'email' => 'admin@jelantahsync.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $operator = User::create([
            'name' => 'Operator Lapangan',
            'email' => 'operator@jelantahsync.test',
            'password' => 'password',
            'role' => 'operator',
        ]);

        $collector = User::create([
            'name' => 'Collector',
            'email' => 'collector@jelantahsync.test',
            'password' => 'password',
            'role' => 'collector',
        ]);

        // Operator ditugaskan ke SWK-001..005 (PRD FR-02).
        $operator->swks()->sync($swks->take(5)->pluck('id')->all());

        Card::withoutEvents(fn () => Card::create([
            'uid' => '04FF0011',
            'uid_hash' => Card::hashUid('04FF0011'),
            'holder_type' => 'collector',
            'holder_id' => $collector->id,
            'is_active' => true,
        ]));

        PointsRule::withoutEvents(fn () => PointsRule::create([
            'per_kg' => config('jelantahsync.points.per_kg'),
            'valid_from' => now()->subYear(),
            'valid_to' => null,
            'notes' => 'ASUMSI: nilai final menunggu DISKOP',
        ]));

        Offtaker::create([
            'name' => 'PT Bioenergi Contoh',
            'price_per_l' => 6000,
        ]);

        $this->command?->info(sprintf(
            'Seed awal: %d SWK, %d device, admin=%s, collector=%s',
            count($devices),
            count($devices),
            $admin->email,
            $collector->email,
        ));
    }

    /**
     * Membaca docs/data/swk.csv (48 baris, lokasi peta, lapak ASUMSI) dan mengisi geography.
     *
     * @return \Illuminate\Support\Collection<int, Swk>
     */
    private function seedSwk()
    {
        $path = base_path('../docs/data/swk.csv');

        if (! is_file($path)) {
            throw new \RuntimeException("File data SWK tidak ditemukan: {$path}");
        }

        $lines = array_map('str_getcsv', file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $header = array_map('trim', array_shift($lines));

        foreach ($lines as $line) {
            $row = array_combine($header, $line);

            $swk = Swk::create([
                'code' => $row['code'],
                'name' => $row['name'],
                'address' => $row['address'],
                'district' => $row['district'],
                'active_stalls' => (int) $row['active_stalls'],
                'open_hours' => $row['open_hours'],
                'signal_quality' => $row['signal_quality'],
                'data_source' => $row['data_source'] ?? null,
                'is_active' => true,
            ]);

            DB::statement(
                'UPDATE swk SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
                [(float) $row['lng'], (float) $row['lat'], $swk->id],
            );
        }

        return Swk::query()->orderBy('id')->get();
    }
}
