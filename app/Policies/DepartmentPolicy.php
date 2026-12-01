<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::EMPLOYEE,
            UserRole::DEPARTMENT_APPROVER,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function view(User $user, Department $department): bool
    {
        if ($user->organization_id !== $department->organization_id) {
            return false;
        }

        if ($user->hasRole(UserRole::EMPLOYEE, UserRole::DEPARTMENT_APPROVER)) {
            return $user->department_id === $department->id;
        }

        return $user->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN);
    }

    public function update(User $user, Department $department): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN)
            && $user->organization_id === $department->organization_id;
    }
}
