<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'price_per_l' => 'float',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function offtaker(): BelongsTo
    {
        return $this->belongsTo(Offtaker::class);
    }
}
