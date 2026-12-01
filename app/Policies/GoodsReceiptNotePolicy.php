<?php

namespace App\Policies;

use App\Enums\PoStatus;
use App\Enums\UserRole;
use App\Models\GoodsReceiptNote;
use App\Models\PurchaseOrder;
use App\Models\User;

class GoodsReceiptNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(...UserRole::internalRoles());
    }

    public function view(User $user, GoodsReceiptNote $grn): bool
    {
        if ($user->organization_id !== $grn->organization_id) {
            return false;
        }

        if ($user->hasRole(UserRole::EMPLOYEE)) {
            return $grn->purchaseOrder?->rfq?->purchaseRequisition?->requester_id === $user->id;
        }

        return $user->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::DEPARTMENT_APPROVER,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function create(User $user, PurchaseOrder $po): bool
    {
        if ($user->organization_id !== $po->organization_id) {
            return false;
        }

        if (! $user->hasRole(UserRole::EMPLOYEE)) {
            return false;
        }

        if ($po->status === PoStatus::CANCELLED) {
            return false;
        }

        return $po->rfq?->purchaseRequisition?->requester_id === $user->id;
    }
}
