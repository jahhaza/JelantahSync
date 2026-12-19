<?php

namespace App\Policies;

use App\Models\Swk;
use App\Models\User;

/**
 * FR-02: admin penuh; operator read-only dan hanya SWK yang ditugaskan;
 * collector/vendor tidak punya akses master data.
 */
class SwkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function view(User $user, Swk $swk): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $user->swks()->whereKey($swk->id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Swk $swk): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Swk $swk): bool
    {
        return $user->isAdmin();
    }
}
