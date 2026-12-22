<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

/** FR-14: admin CRUD; operator boleh mendaftar & mengubah pedagang di SWK miliknya (PRD peran), hapus hanya admin. */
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
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function update(User $user, Vendor $vendor): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $user->swks()->whereKey($vendor->swk_id)->exists());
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
