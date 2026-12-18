<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeviceEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'device_ts' => 'datetime',
            'received_at' => 'datetime',
            'is_simulated' => 'boolean',
            'seq' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class, 'event_id');
    }

    public function telemetry(): HasOne
    {
        return $this->hasOne(Telemetry::class, 'event_id');
    }
}
