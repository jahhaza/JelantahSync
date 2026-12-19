<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;

/** FR-15: registrasi kartu hanya admin. */
class CardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Card $card): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Card $card): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Card $card): bool
    {
        return $user->isAdmin();
    }
}
