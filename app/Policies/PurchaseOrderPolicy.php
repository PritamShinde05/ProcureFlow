<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Vendor;

class PurchaseOrderPolicy
{
    public function viewAny(User|Vendor $actor): bool
    {
        if ($actor instanceof Vendor) {
            return true;
        }

        return $actor->hasRole(...UserRole::internalRoles());
    }

    public function view(User|Vendor $actor, PurchaseOrder $po): bool
    {
        if ($actor instanceof Vendor) {
            return $po->vendor_id === $actor->id;
        }

        if ($actor->organization_id !== $po->organization_id) {
            return false;
        }

        if ($actor->hasRole(UserRole::EMPLOYEE)) {
            return $po->rfq?->purchaseRequisition?->requester_id === $actor->id;
        }

        return $actor->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::DEPARTMENT_APPROVER,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function resendEmail(User $user, PurchaseOrder $po): bool
    {
        return $user->organization_id === $po->organization_id
            && $user->hasRole(UserRole::PROCUREMENT_OFFICER, UserRole::ORG_ADMIN);
    }
}
