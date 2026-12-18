<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'device_ts' => 'datetime',
            'water_detected' => 'boolean',
            'accepted' => 'boolean',
            'sensor_flags' => 'array',
            'weight_g' => 'float',
            'volume_ml' => 'float',
            'density' => 'float',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(DeviceEvent::class, 'event_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
