<?php

namespace App\Policies;

use App\Models\Offtaker;
use App\Models\User;

/** FR-16/FR-72: master offtaker dikelola admin. */
class OfftakerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Offtaker $offtaker): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Offtaker $offtaker): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Offtaker $offtaker): bool
    {
        return $user->isAdmin();
    }
}
