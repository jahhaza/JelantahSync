<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Offtaker extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['price_per_l' => 'float'];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
