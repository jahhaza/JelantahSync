<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['volume_l' => 'float'];
    }

    public function pickups(): BelongsToMany
    {
        return $this->belongsToMany(Pickup::class, 'batch_pickups');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
