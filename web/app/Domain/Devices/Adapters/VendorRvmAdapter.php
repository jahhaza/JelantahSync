<?php

namespace App\Domain\Devices\Adapters;

use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\Data\IngestResult;
use App\Domain\Devices\Exceptions\DeviceAuthException;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Stub RVM vendor (Fase 3).
 *
 * TODO(HW-07): petakan format vendor ke DeviceEventData.
 */
class VendorRvmAdapter implements DeviceAdapter
{
    public function authenticate(Request $request): Device
    {
        // TODO(HW-07): verifikasi tanda tangan sesuai skema vendor.
        throw new DeviceAuthException('PROTOCOL_MISMATCH');
    }

    public function toEvents(Device $device, array $payload): Collection
    {
        // TODO(HW-07): implementasi pemetaan payload vendor.
        throw new LogicException('VendorRvmAdapter belum diimplementasikan (HW-07).');
    }

    public function buildResponse(Device $device, IngestResult $result): array
    {
        // TODO(HW-07): bentuk respons vendor.
        throw new LogicException('VendorRvmAdapter belum diimplementasikan (HW-07).');
    }

    public function source(Device $device): string
    {
        return 'vendor';
    }
}
