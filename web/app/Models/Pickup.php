<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pickup extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'drained_at' => 'datetime',
            'volume_l' => 'float',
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

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function routeStop(): BelongsTo
    {
        return $this->belongsTo(RouteStop::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'batch_pickups');
    }
}
