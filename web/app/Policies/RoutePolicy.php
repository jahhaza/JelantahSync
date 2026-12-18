<?php

namespace App\Policies;

use App\Models\Route;
use App\Models\User;

/** FR-60/61: admin membuat rencana; collector melihat rencana untuk navigasi. */
class RoutePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'operator', 'collector'], true);
    }

    public function view(User $user, Route $route): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Route $route): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Route $route): bool
    {
        return $user->isAdmin();
    }
}
