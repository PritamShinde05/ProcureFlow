<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN)
            && $user->organization_id === $model->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN)
            && $user->organization_id === $model->organization_id;
    }
}
