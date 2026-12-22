<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

/** FR-02/FR-12: operator melihat mesin pada SWK miliknya; admin CRUD. */
class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function view(User $user, Device $device): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $user->swks()->whereKey($device->swk_id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Device $device): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Device $device): bool
    {
        return $user->isAdmin();
    }

    /** FR-27: halaman Log Sync mengikuti scope SWK operator. */
    public function viewLog(User $user, Device $device): bool
    {
        return $this->view($user, $device);
    }
}
