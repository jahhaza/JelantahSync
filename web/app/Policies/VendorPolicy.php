<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

/** FR-14: operator read-only pada pedagang di SWK miliknya; admin CRUD. */
class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $user->swks()->whereKey($vendor->swk_id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin();
    }

    /** FR-53: penukaran poin oleh operator pada pedagang SWK miliknya. */
    public function redeem(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $user->swks()->whereKey($vendor->swk_id)->exists());
    }
}
