<?php

namespace App\Policies;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Models\OrganizationVendor;
use App\Models\User;
use App\Models\Vendor;

class OrganizationVendorPolicy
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

    public function view(User|Vendor $actor, OrganizationVendor $orgVendor): bool
    {
        if ($actor instanceof Vendor) {
            return $orgVendor->vendor_id === $actor->id;
        }

        if ($actor->organization_id !== $orgVendor->organization_id) {
            return false;
        }

        if ($actor->hasRole(UserRole::PROCUREMENT_OFFICER)) {
            return $orgVendor->kyc_status === KycStatus::VERIFIED;
        }

        return $actor->hasRole(UserRole::ORG_ADMIN, UserRole::FINANCE_CONTROLLER);
    }

    public function invite(User $user): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN);
    }

    public function decideKyc(User $user, OrganizationVendor $orgVendor): bool
    {
        return $user->hasRole(UserRole::ORG_ADMIN)
            && $user->organization_id === $orgVendor->organization_id;
    }

    public function uploadKyc(Vendor $vendor, OrganizationVendor $orgVendor): bool
    {
        return $orgVendor->vendor_id === $vendor->id;
    }
}
