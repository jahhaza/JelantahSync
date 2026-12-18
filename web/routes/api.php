<?php

use App\Http\Controllers\Api\DeviceConfigController;
use App\Http\Controllers\Api\DeviceSyncController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Device API v1 (kontrak: docs/device-api-v1.yaml, BEKU)
|--------------------------------------------------------------------------
|
| Prefix /api/v1 didaftarkan di bootstrap/app.php. Semua endpoint memakai
| middleware device.auth: 404 -> 401 -> 403, lalu aturan body/rate limit.
|
*/

Route::prefix('devices/{device_id}')->middleware('device.auth')->group(function () {
    Route::post('sync', DeviceSyncController::class);
    Route::get('config', DeviceConfigController::class);

    // [HW-03] ack perintah: kontrak sudah ada, antrean perintah belum.
    Route::post('commands/{command_id}/ack', fn () => response()->json([
        'code' => 'NOT_IMPLEMENTED',
        'ref' => 'HW-03',
    ], 501));
});
