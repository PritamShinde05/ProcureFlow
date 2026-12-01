<?php

namespace App\Policies;

use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;

class RfqQuotePolicy
{
    /**
     * Staff can list/view RFQ quotes ONLY after deadline_at has passed and RFQ is not DRAFT.
     */
    public function viewAny(User|Vendor $actor, Rfq $rfq): bool
    {
        if ($actor instanceof Vendor) {
            return $rfq->status !== RfqStatus::DRAFT
                && $rfq->vendors()->where('vendors.id', $actor->id)->exists();
        }

        if ($actor->organization_id !== $rfq->organization_id) {
            return false;
        }

        if (! $actor->hasRole(UserRole::PROCUREMENT_OFFICER, UserRole::FINANCE_CONTROLLER)) {
            return false;
        }

        return $rfq->canRevealQuotes();
    }

    /**
     * FR-12: Staff only when now() >= rfq.deadline_at and not DRAFT;
     * Vendor only on their own quote.
     */
    public function view(User|Vendor $actor, RfqQuote $quote): bool
    {
        if ($actor instanceof Vendor) {
            return $quote->vendor_id === $actor->id;
        }

        $rfq = $quote->rfq;
        if (! $rfq || $actor->organization_id !== $rfq->organization_id) {
            return false;
        }

        if (! $actor->hasRole(UserRole::PROCUREMENT_OFFICER, UserRole::FINANCE_CONTROLLER)) {
            return false;
        }

        return $rfq->canRevealQuotes();
    }

    public function submit(User|Vendor $actor, Rfq $rfq): bool
    {
        if (! ($actor instanceof Vendor)) {
            return false;
        }

        if ($rfq->status !== RfqStatus::OPEN || $rfq->isPastDeadline()) {
            return false;
        }

        return $rfq->vendors()->where('vendors.id', $actor->id)->exists();
    }
}
