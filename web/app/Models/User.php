<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** SWK yang ditugaskan (operator); admin tidak dibatasi. */
    public function swks(): BelongsToMany
    {
        return $this->belongsToMany(Swk::class, 'user_swk', 'user_id', 'swk_id');
    }

    /** Kartu collector milik user ini. */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class, 'holder_id')->where('holder_type', 'collector');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** SWK yang boleh dilihat pengguna; null = semua (admin). */
    public function visibleSwkIds(): ?array
    {
        return $this->isAdmin() ? null : $this->swks()->pluck('swk.id')->all();
    }
}
