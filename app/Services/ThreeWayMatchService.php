<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Jobs\NotifyVendor;
use App\Models\VendorInvoice;
use Illuminate\Support\Facades\DB;

class ThreeWayMatchService
{
    public function match(VendorInvoice $invoice): VendorInvoice
    {
        return DB::transaction(function () use ($invoice): VendorInvoice {
            $invoice = VendorInvoice::withoutGlobalScopes()
                // Queue job runs outside tenant web guard; lock row inside transaction
                ->lockForUpdate()
                ->with(['organization', 'items.poItem', 'vendor'])
                ->findOrFail($invoice->id);

            // Idempotency: do not overwrite manually resolved or rejected invoices
            if ($invoice->resolved_at !== null || $invoice->status === InvoiceStatus::REJECTED) {
                return $invoice;
            }

            $tolerancePct = (float) ($invoice->organization?->matching_tolerance ?? 2.00);
            $toleranceBps = (int) round($tolerancePct * 100); // e.g., 2.00% -> 200 basis points

            $discrepancies = [];
            $matchDetails = [];

            foreach ($invoice->items as $item) {
                $poItem = $item->poItem;
                $acceptedQty = $poItem->acceptedQuantity();
                $damagedQty = $poItem->damagedQuantity();
                $priorBilledQty = $poItem->billedQuantity(excludeInvoiceId: $invoice->id);
                $cumulativeBilledQty = $priorBilledQty + $item->quantity;

                $poUnitCents = $this->toCents($poItem->unit_price);
                $invUnitCents = $this->toCents($item->unit_price);

                $itemIssues = [];

                // FR-25: Cumulative invoiced quantity across non-rejected invoices can NEVER exceed accepted GRN quantity
                if ($cumulativeBilledQty > $acceptedQty) {
                    $damagedNote = $damagedQty > 0 ? " ({$damagedQty} damaged units excluded)" : '';
                    $itemIssues[] = sprintf(
                        'Billed quantity (%d cumulative) exceeds accepted GRN quantity (%d)%s.',
                        $cumulativeBilledQty,
                        $acceptedQty,
                        $damagedNote
                    );
                } elseif (($item->quantity * 10000) > ($acceptedQty * (10000 + $toleranceBps))) {
                    $itemIssues[] = sprintf(
                        'Invoice quantity (%d) exceeds accepted GRN quantity (%d) beyond %.2f%% tolerance.',
                        $item->quantity,
                        $acceptedQty,
                        $tolerancePct
                    );
                }

                // FR-22/23: Unit price tolerance check using exact integer basis points
                if (($invUnitCents * 10000) > ($poUnitCents * (10000 + $toleranceBps))) {
                    $pctOver = $poUnitCents > 0
                        ? round((($invUnitCents - $poUnitCents) / $poUnitCents) * 100, 2)
                        : 100.0;
                    $itemIssues[] = sprintf(
                        'Unit price ($%s) is %.2f%% above PO price ($%s), exceeding %.2f%% tolerance.',
                        number_format((float) $item->unit_price, 2),
                        $pctOver,
                        number_format((float) $poItem->unit_price, 2),
                        $tolerancePct
                    );
                }

                $note = $itemIssues !== [] ? implode(' ', $itemIssues) : null;
                $item->update(['discrepancy_note' => $note]);

                $matchDetails[] = [
                    'po_item_id' => $poItem->id,
                    'description' => $poItem->description,
                    'po_qty' => $poItem->quantity,
                    'grn_accepted_qty' => $acceptedQty,
                    'grn_damaged_qty' => $damagedQty,
                    'prior_billed_qty' => $priorBilledQty,
                    'invoice_qty' => $item->quantity,
                    'po_unit_price' => (string) $poItem->unit_price,
                    'invoice_unit_price' => (string) $item->unit_price,
                    'passed' => $itemIssues === [],
                    'issues' => $itemIssues,
                ];

                if ($itemIssues !== []) {
                    $discrepancies[] = "{$poItem->description}: {$note}";
                }
            }

            if ($discrepancies !== []) {
                $reason = implode(' | ', $discrepancies);
                $invoice->update([
                    'status' => InvoiceStatus::DISCREPANCY_HOLD,
                    'discrepancy_reason' => $reason,
                    'match_details' => $matchDetails,
                ]);

                AuditService::record(null, 'invoice.discrepancy_hold', $invoice, null, [
                    'status' => InvoiceStatus::DISCREPANCY_HOLD->value,
                    'discrepancy_reason' => $reason,
                ], $invoice->organization_id);
            } else {
                $invoice->update([
                    'status' => InvoiceStatus::APPROVED_FOR_PAYMENT,
                    'discrepancy_reason' => null,
                    'match_details' => $matchDetails,
                ]);

                AuditService::record(null, 'invoice.approved_for_payment', $invoice, null, [
                    'status' => InvoiceStatus::APPROVED_FOR_PAYMENT->value,
                ], $invoice->organization_id);
            }

            NotifyVendor::dispatch($invoice->vendor, 'invoice_outcome', ['invoice_id' => $invoice->id])->afterCommit();

            return $invoice->fresh('items');
        });
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) bcmul(number_format((float) $amount, 2, '.', ''), '100', 0);
    }
}
