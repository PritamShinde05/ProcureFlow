<?php

namespace App\Services;

use App\Enums\PrStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Jobs\NotifyVendor;
use App\Jobs\SendPurchaseOrder;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AwardService
{
    public function award(Rfq $rfq, RfqQuote $quote, User $officer, ?string $justification = null): PurchaseOrder
    {
        return DB::transaction(function () use ($rfq, $quote, $officer, $justification): PurchaseOrder {
            $rfq = Rfq::lockForUpdate()->with(['purchaseRequisition', 'quotes'])->findOrFail($rfq->id);
            $rfq->syncDeadlineStatusIfExpired();

            abort_unless($rfq->status === RfqStatus::CLOSED && $rfq->isPastDeadline(), 409, 'RFQ is not closed and ready for award.');

            $quote = RfqQuote::lockForUpdate()
                ->where('rfq_id', $rfq->id)
                ->with(['items.prItem', 'vendor'])
                ->findOrFail($quote->id);

            $lowestTotal = $rfq->quotes->min(fn (RfqQuote $q) => (float) $q->total);
            $isSingleBid = $rfq->quotes->count() === 1;
            $isNonLowest = bccomp((string) $quote->total, number_format((float) $lowestTotal, 2, '.', ''), 2) === 1;

            if (($isSingleBid || $isNonLowest) && blank($justification)) {
                throw ValidationException::withMessages([
                    'award_justification' => $isSingleBid
                        ? 'A written justification is required when awarding a single-bid RFQ.'
                        : 'A written justification is required when awarding to a bidder who is not the lowest total cost.',
                ]);
            }

            $quote->update(['status' => QuoteStatus::AWARDED]);
            $rfq->quotes()->whereKeyNot($quote->id)->update(['status' => QuoteStatus::LOST]);

            $po = PurchaseOrder::createFromQuote($quote, $officer);

            $rfq->update([
                'status' => RfqStatus::AWARDED,
                'award_justification' => $justification,
                'awarded_at' => now(),
            ]);

            $rfq->purchaseRequisition->update(['status' => PrStatus::PO_CREATED]);

            AuditService::record($officer, 'rfq.awarded', $rfq, ['status' => RfqStatus::CLOSED->value], [
                'status' => RfqStatus::AWARDED->value,
                'winning_quote_id' => $quote->id,
                'purchase_order_id' => $po->id,
                'award_justification' => $justification,
            ]);

            SendPurchaseOrder::dispatch($po)->afterCommit();
            NotifyVendor::dispatch($quote->vendor, 'rfq_awarded', ['po_id' => $po->id, 'rfq_id' => $rfq->id])->afterCommit();

            return $po;
        });
    }
}
