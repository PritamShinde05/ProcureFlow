<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;

class VendorInvoicePolicy
{
    public function viewAny(User|Vendor $actor): bool
    {
        if ($actor instanceof Vendor) {
            return true;
        }

        return $actor->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function view(User|Vendor $actor, VendorInvoice $invoice): bool
    {
        if ($actor instanceof Vendor) {
            return $invoice->vendor_id === $actor->id;
        }

        return $actor->organization_id === $invoice->organization_id
            && $actor->hasRole(
                UserRole::ORG_ADMIN,
                UserRole::FINANCE_CONTROLLER,
                UserRole::PROCUREMENT_OFFICER
            );
    }

    public function create(User|Vendor $actor, PurchaseOrder $po): bool
    {
        if (! ($actor instanceof Vendor)) {
            return false;
        }

        return $po->vendor_id === $actor->id;
    }

    public function resolve(User|Vendor $actor, VendorInvoice $invoice): bool
    {
        if (! ($actor instanceof User)) {
            return false;
        }

        return $actor->organization_id === $invoice->organization_id
            && $actor->hasRole(UserRole::FINANCE_CONTROLLER)
            && $invoice->status === InvoiceStatus::DISCREPANCY_HOLD;
    }
}
