<?php

namespace App\Http\Middleware;

use App\Domain\Devices\AdapterRegistry;
use App\Domain\Devices\AuthFailureRecorder;
use App\Domain\Devices\Exceptions\DeviceAuthException;
use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Urutan cek device (Revisi 3): 404 -> 401 -> 403. Body/rate limit di controller
 * agar 422/413/429 berada setelah autentikasi.
 */
class AuthenticateDevice
{
    public function __construct(
        private readonly AdapterRegistry $registry,
        private readonly AuthFailureRecorder $failures,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $device = Device::query()
            ->where('code', (string) $request->route('device_id'))
            ->first();

        if (! $device) {
            return $this->error('UNKNOWN_DEVICE', 404);
        }

        $headerId = (string) $request->header('X-Device-Id', '');
        if ($headerId === '' || $headerId !== $device->code) {
            $this->failures->record($device, 'DEVICE_ID_MISMATCH', $request->ip());

            return $this->error('INVALID_SIGNATURE', 401);
        }

        $protocol = (string) $request->header('X-Protocol', '');
        if ($protocol !== $device->protocol) {
            $this->failures->record($device, 'PROTOCOL_MISMATCH', $request->ip());

            return $this->error('INVALID_SIGNATURE', 401);
        }

        try {
            $adapter = $this->registry->for($device);
            $request->attributes->set('device', $device);
            $adapter->authenticate($request);
        } catch (DeviceAuthException $e) {
            $this->failures->record($device, $e->reason, $request->ip());

            return $this->error('INVALID_SIGNATURE', 401);
        }

        if ($device->status !== 'active') {
            return $this->error('DEVICE_DISABLED', 403);
        }

        $request->attributes->set('device', $device);
        $request->attributes->set('adapter', $adapter);

        return $next($request);
    }

    private function error(string $code, int $status): Response
    {
        return response()->json(['code' => $code], $status);
    }
}
