<?php

namespace App\Policies;

use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\Rfq;
use App\Models\User;
use App\Models\Vendor;

class RfqPolicy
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

    public function view(User|Vendor $actor, Rfq $rfq): bool
    {
        if ($actor instanceof Vendor) {
            return $rfq->status !== RfqStatus::DRAFT
                && $rfq->vendors()->where('vendors.id', $actor->id)->exists();
        }

        if ($actor->organization_id !== $rfq->organization_id) {
            return false;
        }

        return $actor->hasRole(
            UserRole::ORG_ADMIN,
            UserRole::FINANCE_CONTROLLER,
            UserRole::PROCUREMENT_OFFICER
        );
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER);
    }

    public function update(User $user, Rfq $rfq): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER)
            && $user->organization_id === $rfq->organization_id
            && in_array($rfq->status, [RfqStatus::DRAFT, RfqStatus::OPEN], true);
    }

    public function publish(User $user, Rfq $rfq): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER)
            && $user->organization_id === $rfq->organization_id
            && $rfq->status === RfqStatus::DRAFT;
    }

    public function extendDeadline(User $user, Rfq $rfq): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER)
            && $user->organization_id === $rfq->organization_id
            && $rfq->status === RfqStatus::CLOSED
            && $rfq->quotes()->count() === 0
            && $rfq->deadline_extended_count < 1;
    }

    public function cancel(User $user, Rfq $rfq): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER)
            && $user->organization_id === $rfq->organization_id
            && in_array($rfq->status, [RfqStatus::DRAFT, RfqStatus::OPEN, RfqStatus::CLOSED], true);
    }

    public function compare(User $user, Rfq $rfq): bool
    {
        if ($user->organization_id !== $rfq->organization_id) {
            return false;
        }

        if (! $user->hasRole(UserRole::PROCUREMENT_OFFICER, UserRole::FINANCE_CONTROLLER)) {
            return false;
        }

        return $rfq->canRevealQuotes();
    }

    public function award(User $user, Rfq $rfq): bool
    {
        return $user->hasRole(UserRole::PROCUREMENT_OFFICER)
            && $user->organization_id === $rfq->organization_id
            && $rfq->canRevealQuotes()
            && $rfq->status === RfqStatus::CLOSED;
    }
}
