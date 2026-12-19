<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

/** FR-70/71: pencatatan batch pengangkutan oleh admin. */
class BatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Batch $batch): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Batch $batch): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Batch $batch): bool
    {
        return $user->isAdmin();
    }

    /** FR-72: pencatatan penjualan batch oleh admin. */
    public function sell(User $user, Batch $batch): bool
    {
        return $user->isAdmin();
    }
}
