<?php

namespace App\Policies;

use App\Models\Anomaly;
use App\Models\User;

/** FR-80: admin & operator (SWK-nya) boleh meninjau anomali. */
class AnomalyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function view(User $user, Anomaly $anomaly): bool
    {
        return $user->isAdmin()
            || ($user->role === 'operator' && $anomaly->device_id !== null
                && $user->swks()->whereKey($anomaly->device?->swk_id)->exists());
    }

    public function update(User $user, Anomaly $anomaly): bool
    {
        return $this->view($user, $anomaly);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
