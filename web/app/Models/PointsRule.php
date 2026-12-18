<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointsRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'per_kg' => 'float',
            'valid_from' => 'datetime',
            'valid_to' => 'datetime',
        ];
    }

    /** Aturan yang berlaku pada waktu tertentu: [valid_from, valid_to). */
    public function scopeForTimestamp($query, $timestamp)
    {
        return $query->where('valid_from', '<=', $timestamp)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', $timestamp));
    }
}
