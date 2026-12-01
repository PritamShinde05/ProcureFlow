<?php

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\PrStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Jobs\NotifyVendor;
use App\Models\OrganizationVendor;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RfqService
{
    public const MINIMUM_WINDOW_HOURS = 24;

    public function createFromPr(PurchaseRequisition $pr, User $officer, array $data): Rfq
    {
        return DB::transaction(function () use ($pr, $officer, $data): Rfq {
            $pr = PurchaseRequisition::lockForUpdate()->with('items')->findOrFail($pr->id);

            if ($pr->status !== PrStatus::APPROVED) {
                throw ValidationException::withMessages([
                    'purchase_requisition_id' => 'Only APPROVED purchase requisitions can be converted into an RFQ.',
                ]);
            }

            if ($pr->rfq()->exists()) {
                throw ValidationException::withMessages([
                    'purchase_requisition_id' => 'An RFQ already exists for this requisition.',
                ]);
            }

            $vendorIds = array_values(array_unique(array_map('intval', $data['vendor_ids'])));
            $this->validateInvitedVendors($pr->organization_id, $vendorIds);

            $deadlineUtc = Carbon::parse($data['deadline_at'], $officer->organization->timezone ?? 'UTC')->setTimezone('UTC');
            $this->validateDeadline($deadlineUtc);

            $sequence = Rfq::withoutGlobalScopes()
                ->where('organization_id', $officer->organization_id)
                ->count() + 1;

            $publishNow = (bool) ($data['publish'] ?? true);

            $rfq = Rfq::create([
                'organization_id' => $officer->organization_id,
                'purchase_requisition_id' => $pr->id,
                'created_by' => $officer->id,
                'number' => sprintf('RFQ-%s-%04d', now()->format('Y'), $sequence),
                'title' => $data['title'] ?? $pr->title,
                'specifications' => $data['specifications'] ?? null,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'deadline_at' => $deadlineUtc,
                'status' => $publishNow ? RfqStatus::OPEN : RfqStatus::DRAFT,
            ]);

            $syncPayload = [];
            foreach ($vendorIds as $vid) {
                $syncPayload[$vid] = ['invited_at' => now()];
            }
            $rfq->vendors()->sync($syncPayload);

            $pr->update(['status' => PrStatus::RFQ_CREATED]);

            AuditService::record($officer, 'rfq.created', $rfq, null, [
                'rfq_number' => $rfq->number,
                'status' => $rfq->status->value,
                'invited_vendor_ids' => $vendorIds,
            ]);

            if ($publishNow) {
                $this->notifyInvitedVendors($rfq);
            }

            return $rfq->load(['vendors', 'purchaseRequisition.items']);
        });
    }

    public function publish(Rfq $rfq, User $officer): Rfq
    {
        return DB::transaction(function () use ($rfq, $officer): Rfq {
            $rfq = Rfq::lockForUpdate()->with('vendors')->findOrFail($rfq->id);

            if ($rfq->status !== RfqStatus::DRAFT) {
                throw ValidationException::withMessages(['status' => 'Only draft RFQs can be published.']);
            }

            $this->validateInvitedVendors($rfq->organization_id, $rfq->vendors->pluck('id')->all());
            $this->validateDeadline($rfq->deadline_at);

            $rfq->update(['status' => RfqStatus::OPEN]);

            AuditService::record($officer, 'rfq.published', $rfq, ['status' => RfqStatus::DRAFT->value], [
                'status' => RfqStatus::OPEN->value,
            ]);

            $this->notifyInvitedVendors($rfq);

            return $rfq;
        });
    }

    public function extendDeadline(Rfq $rfq, User $officer, Carbon $newDeadlineUtc): Rfq
    {
        return DB::transaction(function () use ($rfq, $officer, $newDeadlineUtc): Rfq {
            $rfq = Rfq::lockForUpdate()->findOrFail($rfq->id);

            if ($rfq->status !== RfqStatus::CLOSED || $rfq->quotes()->count() > 0 || $rfq->deadline_extended_count >= 1) {
                throw ValidationException::withMessages([
                    'deadline_at' => 'Deadline can only be extended once on a closed RFQ with zero quotes.',
                ]);
            }

            $this->validateDeadline($newDeadlineUtc);

            $oldDeadline = $rfq->deadline_at->toIso8601String();
            $rfq->update([
                'deadline_at' => $newDeadlineUtc,
                'deadline_extended_count' => $rfq->deadline_extended_count + 1,
                'status' => RfqStatus::OPEN,
            ]);

            AuditService::record($officer, 'rfq.deadline_extended', $rfq, ['deadline_at' => $oldDeadline], [
                'deadline_at' => $newDeadlineUtc->toIso8601String(),
            ]);

            return $rfq;
        });
    }

    public function cancel(Rfq $rfq, User $officer): Rfq
    {
        return DB::transaction(function () use ($rfq, $officer): Rfq {
            $rfq = Rfq::lockForUpdate()->with('purchaseRequisition')->findOrFail($rfq->id);

            if (! in_array($rfq->status, [RfqStatus::DRAFT, RfqStatus::OPEN, RfqStatus::CLOSED], true)) {
                throw ValidationException::withMessages(['status' => 'This RFQ cannot be cancelled.']);
            }

            $oldStatus = $rfq->status->value;
            $rfq->update(['status' => RfqStatus::CANCELLED]);
            $rfq->purchaseRequisition->update(['status' => PrStatus::CANCELLED]);

            AuditService::record($officer, 'rfq.cancelled', $rfq, ['status' => $oldStatus], [
                'status' => RfqStatus::CANCELLED->value,
            ]);

            return $rfq;
        });
    }

    public function submitQuote(Rfq $rfq, Vendor $vendor, array $data): RfqQuote
    {
        return DB::transaction(function () use ($rfq, $vendor, $data): RfqQuote {
            $rfq = Rfq::lockForUpdate()->with('purchaseRequisition.items')->findOrFail($rfq->id);

            if ($rfq->status !== RfqStatus::OPEN || $rfq->isPastDeadline()) {
                throw ValidationException::withMessages([
                    'deadline' => 'Quote submission closed: the RFQ deadline has passed.',
                ]);
            }

            if (! $rfq->vendors()->where('vendors.id', $vendor->id)->exists()) {
                abort(403, 'You are not invited to this RFQ.');
            }

            $prItems = $rfq->purchaseRequisition->items->keyBy('id');
            $submittedItems = collect($data['items'])->keyBy('pr_item_id');

            if ($submittedItems->count() !== $prItems->count() || $prItems->keys()->diff($submittedItems->keys())->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'You must quote every line item in this RFQ.',
                ]);
            }

            $total = '0.00';
            $preparedItems = [];

            foreach ($prItems as $prItemId => $prItem) {
                $row = $submittedItems->get($prItemId);
                $unitPrice = number_format((float) $row['unit_price'], 2, '.', '');
                if (bccomp($unitPrice, '0.00', 2) !== 1) {
                    throw ValidationException::withMessages([
                        'items' => 'All unit prices must be greater than zero.',
                    ]);
                }
                $lineTotal = bcmul((string) $prItem->quantity, $unitPrice, 2);
                $total = bcadd($total, $lineTotal, 2);

                $preparedItems[] = [
                    'pr_item_id' => $prItem->id,
                    'quantity' => $prItem->quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $quote = RfqQuote::updateOrCreate(
                [
                    'rfq_id' => $rfq->id,
                    'vendor_id' => $vendor->id,
                ],
                [
                    'total' => $total,
                    'delivery_days' => (int) $data['delivery_days'],
                    'validity_days' => (int) ($data['validity_days'] ?? 30),
                    'notes' => $data['notes'] ?? null,
                    'status' => QuoteStatus::SUBMITTED,
                    'submitted_at' => now(),
                ]
            );

            $quote->items()->delete();
            $quote->items()->createMany($preparedItems);

            return $quote->fresh(['items.prItem', 'vendor']);
        });
    }

    /**
     * Build comparison matrix (only callable after policy authorizes compare).
     *
     * @return array{quotes: \Illuminate\Support\Collection, lowest_quote_id: ?int, fastest_quote_id: ?int, is_single_bid: bool}
     */
    public function comparisonMatrix(Rfq $rfq, User $actor): array
    {
        $quotes = RfqQuote::visibleTo($actor)
            ->where('rfq_id', $rfq->id)
            ->with(['vendor', 'items.prItem'])
            ->get();

        // Lowest total (tie-breaker: fastest delivery)
        $lowest = $quotes->sort(function (RfqQuote $a, RfqQuote $b): int {
            $cmp = bccomp((string) $a->total, (string) $b->total, 2);
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a->delivery_days <=> $b->delivery_days;
        })->first();

        // Fastest delivery (tie-breaker: lowest total)
        $fastest = $quotes->sort(function (RfqQuote $a, RfqQuote $b): int {
            $cmp = $a->delivery_days <=> $b->delivery_days;
            if ($cmp !== 0) {
                return $cmp;
            }

            return bccomp((string) $a->total, (string) $b->total, 2);
        })->first();

        return [
            'quotes' => $quotes->values(),
            'lowest_quote_id' => $lowest?->id,
            'fastest_quote_id' => $fastest?->id,
            'is_single_bid' => $quotes->count() === 1,
        ];
    }

    private function validateInvitedVendors(int $organizationId, array $vendorIds): void
    {
        if (count($vendorIds) < 3 || count($vendorIds) > 5) {
            throw ValidationException::withMessages([
                'vendor_ids' => 'An RFQ must invite between 3 and 5 KYC-verified vendors.',
            ]);
        }

        $verifiedCount = OrganizationVendor::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->whereIn('vendor_id', $vendorIds)
            ->where('kyc_status', KycStatus::VERIFIED->value)
            ->count();

        if ($verifiedCount !== count($vendorIds)) {
            throw ValidationException::withMessages([
                'vendor_ids' => 'All invited vendors must be KYC-verified for your organization.',
            ]);
        }
    }

    private function validateDeadline(Carbon $deadlineUtc): void
    {
        $minimumDeadline = now()->addHours(self::MINIMUM_WINDOW_HOURS);
        if ($deadlineUtc->lessThan($minimumDeadline)) {
            throw ValidationException::withMessages([
                'deadline_at' => sprintf(
                    'The bid deadline must be at least %d hours in the future.',
                    self::MINIMUM_WINDOW_HOURS
                ),
            ]);
        }
    }

    private function notifyInvitedVendors(Rfq $rfq): void
    {
        $rfq->loadMissing('vendors');
        foreach ($rfq->vendors as $vendor) {
            NotifyVendor::dispatch($vendor, 'rfq_invited', ['rfq_id' => $rfq->id])->afterCommit();
        }
    }
}
