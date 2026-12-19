<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Str;

/**
 * FR-13: kunci HMAC per device. Plaintext hanya dikembalikan sekali dari
 * create/rotate; yang disimpan adalah kolom terenkripsi (cast `encrypted`),
 * sehingga `devices:export-keys` dan `device.auth` tetap kompatibel.
 */
class DeviceKeyService
{
    public function create(Device $device): string
    {
        return $this->store($device, Str::random(40));
    }

    public function rotate(Device $device): string
    {
        return $this->store($device, Str::random(40));
    }

    private function store(Device $device, string $secret): string
    {
        $device->forceFill(['secret_encrypted' => $secret])->save();

        return $secret;
    }

    /** Kunci aktif device (dipakai CLI export); bukan untuk ditampilkan UI berulang. */
    public function current(Device $device): string
    {
        return (string) $device->secret_encrypted;
    }
}
