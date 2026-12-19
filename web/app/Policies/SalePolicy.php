<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

/** FR-72: catatan penjualan batch hanya dikelola admin. */
class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Sale $sale): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
