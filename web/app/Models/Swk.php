<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Swk extends Model
{
    protected $table = 'swk';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'active_stalls' => 'integer',
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'swk_id');
    }

    public function vendors(): HasMany
    {
        return $this->hasMany(Vendor::class, 'swk_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_swk', 'swk_id', 'user_id');
    }

    /**
     * Kolom geography tidak bisa dibaca langsung; pakai scope ini agar
     * atribut lat/lng tersedia untuk Leaflet (Revisi 3).
     */
    public function scopeWithCoordinates($query)
    {
        return $query->select('swk.*')
            ->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng');
    }

    public function getLatAttribute(): ?float
    {
        return isset($this->attributes['lat']) ? (float) $this->attributes['lat'] : null;
    }

    public function getLngAttribute(): ?float
    {
        return isset($this->attributes['lng']) ? (float) $this->attributes['lng'] : null;
    }

    /** FR-02: operator hanya SWK yang ditugaskan; admin semua. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->isAdmin()
            ? $query
            : $query->whereIn('id', $user->swks()->select('swk_id'));
    }
}
