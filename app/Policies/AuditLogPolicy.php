<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN, UserRole::FINANCE_CONTROLLER);
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $user->organization_id === $log->organization_id
            && $user->hasRole(UserRole::ORG_ADMIN, UserRole::FINANCE_CONTROLLER);
    }
}
