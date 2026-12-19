<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;
use App\Models\Vendor;

/** FR-15/PRD peran: admin CRUD; operator mendaftar & mengubah kartu pedagang di SWK miliknya; hapus hanya admin. */
class CardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function view(User $user, Card $card): bool
    {
        return $user->isAdmin() || $this->operatorOwnsVendorCard($user, $card);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->role === 'operator';
    }

    public function update(User $user, Card $card): bool
    {
        return $user->isAdmin() || $this->operatorOwnsVendorCard($user, $card);
    }

    public function delete(User $user, Card $card): bool
    {
        return $user->isAdmin();
    }

    private function operatorOwnsVendorCard(User $user, Card $card): bool
    {
        return $user->role === 'operator'
            && $card->holder_type === 'vendor'
            && Vendor::whereKey($card->holder_id)
                ->whereIn('swk_id', $user->swks()->pluck('swk.id'))
                ->exists();
    }
}
