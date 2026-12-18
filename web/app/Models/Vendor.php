<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function swk(): BelongsTo
    {
        return $this->belongsTo(Swk::class, 'swk_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class, 'holder_id')
            ->where('holder_type', 'vendor');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(PointsLedger::class);
    }
}
