<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    /** Sumber yang datanya simulasi (PRD FR-26). */
    public const SIMULATED = ['simulator', 'wokwi'];

    /** Badge sumber data (PRD FR-26); is_simulated hanya untuk simulator/wokwi. */
    public const SOURCES = [
        'simulator' => 'SIMULASI',
        'wokwi' => 'WOKWI',
        'physical' => 'FISIK',
        'vendor' => 'VENDOR',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'secret_encrypted' => 'encrypted',
            'tank_capacity_l' => 'float',
            'tank_height_cm' => 'float',
            'config_version' => 'integer',
            'last_seen_at' => 'datetime',
            'last_queue_len' => 'integer',
            'duplicate_events' => 'integer',
            'rssi_last' => 'integer',
            'calibration' => 'array',
        ];
    }

    public function swk(): BelongsTo
    {
        return $this->belongsTo(Swk::class, 'swk_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeviceEvent::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function telemetry(): HasMany
    {
        return $this->hasMany(Telemetry::class);
    }

    public function pickups(): HasMany
    {
        return $this->hasMany(Pickup::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(DeviceCommand::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** Koordinat via SWK, untuk peta (Revisi 3). */
    public function scopeWithCoordinates($query)
    {
        return $query->join('swk', 'swk.id', '=', 'devices.swk_id')
            ->select('devices.*', 'swk.code as swk_code', 'swk.name as swk_name')
            ->selectRaw('ST_Y(swk.location::geometry) as lat, ST_X(swk.location::geometry) as lng');
    }

    public function getLatAttribute(): ?float
    {
        return isset($this->attributes['lat']) ? (float) $this->attributes['lat'] : null;
    }

    public function getLngAttribute(): ?float
    {
        return isset($this->attributes['lng']) ? (float) $this->attributes['lng'] : null;
    }

    /** FR-02: operator hanya mesin pada SWK yang ditugaskan. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isAdmin()
            ? $query
            : $query->whereIn('devices.swk_id', $user->swks()->select('swk_id'));
    }
}
