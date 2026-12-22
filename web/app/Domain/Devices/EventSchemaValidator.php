<?php

namespace App\Domain\Devices;

use App\Domain\Devices\Data\DeviceEventData;
use Illuminate\Support\Facades\Validator;

/**
 * Validasi skema event sesuai docs/device-api-v1.yaml. Event yang gagal
 * tetap disimpan sebagai rejected INVALID_EVENT (Revisi 3).
 */
class EventSchemaValidator
{
    public function passes(DeviceEventData $event): bool
    {
        if ($event->seq === null || $event->seq < 1 || $event->deviceTs === null) {
            return false;
        }

        if (! in_array($event->type, ['deposit', 'drain', 'telemetry'], true)) {
            return false;
        }

        return Validator::make($event->raw, $this->rules($event->type))->passes();
    }

    /** @return array<string, mixed> */
    private function rules(string $type): array
    {
        $base = [
            'seq' => 'required|integer|min:1',
            'type' => 'required|in:deposit,drain,telemetry',
            'ts' => 'required|date',
        ];

        return $base + match ($type) {
            'deposit' => [
                'card_uid' => 'required|string',
                'weight_g' => 'required|numeric|min:0',
                'volume_ml' => 'required|numeric|min:0',
                'density' => 'nullable|numeric|min:0',
                'water_detected' => 'nullable|boolean',
                'accepted' => 'required|boolean',
                'reject_reason' => 'nullable|in:WATER,DENSITY,OVERSIZE,UNKNOWN_CARD',
                'level_before_cm' => 'nullable|numeric|min:0',
                'level_after_cm' => 'nullable|numeric|min:0',
                'device_points' => 'nullable|integer',
            ],
            'drain' => [
                'card_uid' => 'required|string',
                'level_before_cm' => 'required|numeric|min:0',
                'level_after_cm' => 'required|numeric|min:0',
                'button_pressed' => 'nullable|boolean',
            ],
            'telemetry' => [
                'level_cm' => 'required|numeric', // dibiarkan: di-clamp ke 0–100% dan tidak memengaruhi poin,
                'rssi' => 'nullable|integer',
                'uptime_s' => 'nullable|integer',
            ],
        };
    }
}
