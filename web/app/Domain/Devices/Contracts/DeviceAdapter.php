<?php

namespace App\Domain\Devices\Contracts;

use App\Domain\Devices\Data\IngestResult;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Kontrak adapter perangkat (PRD 6.1). Perbedaan format vendor/transport
 * diserap di sini; pipeline setelahnya tidak tahu asal perangkat.
 */
interface DeviceAdapter
{
    /**
     * Verifikasi tanda tangan. Device sudah ditempel middleware di request
     * attribute `device`. Lempar DeviceAuthException bila gagal.
     */
    public function authenticate(Request $request): Device;

    /**
     * Ubah payload mentah menjadi daftar DeviceEventData.
     *
     * @return Collection<int, \App\Domain\Devices\Data\DeviceEventData>
     */
    public function toEvents(Device $device, array $payload): Collection;

    /** Bentuk respons yang dipahami perangkat (ack, duplicate, rejected, config). */
    public function buildResponse(Device $device, IngestResult $result): array;

    /** Sumber data yang dicatat (adapter, bukan perangkat). */
    public function source(Device $device): string;
}
