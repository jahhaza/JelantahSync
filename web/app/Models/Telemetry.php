<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Telemetry extends Model
{
    protected $table = 'telemetry';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'device_ts' => 'datetime',
            'level_cm' => 'float',
            'level_pct' => 'float',
            'door_open' => 'boolean',
            'battery_v' => 'float',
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
}
