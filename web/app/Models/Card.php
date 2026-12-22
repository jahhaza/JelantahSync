<?php

namespace App\Models;

use App\Observers\ConfigVersionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy([ConfigVersionObserver::class])]
class Card extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Pemegang kartu: Vendor atau User (collector). */
    public function holder(): Vendor|User|null
    {
        return $this->holder_type === 'vendor'
            ? Vendor::find($this->holder_id)
            : User::find($this->holder_id);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function hashUid(string $uid): string
    {
        return 'sha256:'.hash('sha256', self::normalizeUid($uid));
    }

    public static function normalizeUid(string $uid): string
    {
        return strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $uid));
    }
}
