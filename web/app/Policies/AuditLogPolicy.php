<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/** FR-03: halaman audit log hanya admin. */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->isAdmin();
    }
}
