<?php

namespace App\Policies;

use App\Enums\PrStatus;
use App\Enums\UserRole;
use App\Models\PurchaseRequisition;
use App\Models\User;

class PurchaseRequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(...UserRole::internalRoles());
    }

    public function view(User $user, PurchaseRequisition $pr): bool
    {
        if ($user->organization_id !== $pr->organization_id) {
            return false;
        }

        return match ($user->role) {
            UserRole::ORG_ADMIN, UserRole::FINANCE_CONTROLLER => true,
            UserRole::EMPLOYEE => $pr->requester_id === $user->id,
            UserRole::DEPARTMENT_APPROVER => $pr->department_id === $user->department_id || $pr->requester_id === $user->id,
            UserRole::PROCUREMENT_OFFICER => in_array($pr->status, [
                PrStatus::APPROVED,
                PrStatus::RFQ_CREATED,
                PrStatus::PO_CREATED,
                PrStatus::CLOSED,
            ], true),
            default => false,
        };
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::EMPLOYEE);
    }

    public function update(User $user, PurchaseRequisition $pr): bool
    {
        return $user->hasRole(UserRole::EMPLOYEE)
            && $user->organization_id === $pr->organization_id
            && $pr->requester_id === $user->id
            && $pr->status === PrStatus::DRAFT;
    }

    public function submit(User $user, PurchaseRequisition $pr): bool
    {
        return $user->hasRole(UserRole::EMPLOYEE)
            && $user->organization_id === $pr->organization_id
            && $pr->requester_id === $user->id
            && $pr->status === PrStatus::DRAFT;
    }

    public function cancel(User $user, PurchaseRequisition $pr): bool
    {
        return $user->hasRole(UserRole::EMPLOYEE)
            && $user->organization_id === $pr->organization_id
            && $pr->requester_id === $user->id
            && in_array($pr->status, [PrStatus::DRAFT, PrStatus::SUBMITTED, PrStatus::APPROVED], true);
    }

    public function approve(User $user, PurchaseRequisition $pr): bool
    {
        if ($user->organization_id !== $pr->organization_id) {
            return false;
        }

        // FR-8: Approver cannot approve their own PR
        if ($pr->requester_id === $user->id) {
            return false;
        }

        if ($pr->status !== PrStatus::SUBMITTED) {
            return false;
        }

        $requiresFinance = $pr->requiresFinanceController();

        if ($requiresFinance) {
            return $user->hasRole(UserRole::FINANCE_CONTROLLER);
        }

        if ($user->hasRole(UserRole::DEPARTMENT_APPROVER) && $user->department_id === $pr->department_id) {
            return true;
        }

        // Fallback per PRD edge case: if requester was a Department Approver with no peer approver, Finance Controller can decide
        if ($user->hasRole(UserRole::FINANCE_CONTROLLER) && $pr->approver_id === $user->id) {
            return true;
        }

        return false;
    }

    public function reject(User $user, PurchaseRequisition $pr): bool
    {
        return $this->approve($user, $pr);
    }
}
