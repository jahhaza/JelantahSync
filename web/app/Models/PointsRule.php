<?php

namespace App\Models;

use App\Observers\ConfigVersionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy([ConfigVersionObserver::class])]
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

    /** Poin per kg yang berlaku pada waktu ts (UTC); fallback config. */
    public static function perKgAt($timestamp): float
    {
        $perKg = static::query()->forTimestamp($timestamp)->orderByDesc('valid_from')->value('per_kg');

        return $perKg !== null ? (float) $perKg : (float) config('jelantahsync.points.per_kg');
    }

    /** Aturan yang berlaku pada waktu tertentu: [valid_from, valid_to). */
    public function scopeForTimestamp($query, $timestamp)
    {
        return $query->where('valid_from', '<=', $timestamp)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>', $timestamp));
    }
}
