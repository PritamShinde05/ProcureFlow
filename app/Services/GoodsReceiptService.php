<?php

namespace App\Services;

use App\Enums\GrnType;
use App\Enums\InvoiceStatus;
use App\Enums\PoStatus;
use App\Jobs\RunThreeWayMatch;
use App\Models\GoodsReceiptNote;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsReceiptService
{
    public function recordReceipt(PurchaseOrder $po, User $receiver, array $data): GoodsReceiptNote
    {
        return DB::transaction(function () use ($po, $receiver, $data): GoodsReceiptNote {
            $po = PurchaseOrder::lockForUpdate()->with('items')->findOrFail($po->id);
            $poItems = $po->items->keyBy('id');

            $sequence = GoodsReceiptNote::withoutGlobalScopes()
                ->where('organization_id', $po->organization_id)
                ->count() + 1;

            $grn = GoodsReceiptNote::create([
                'organization_id' => $po->organization_id,
                'purchase_order_id' => $po->id,
                'received_by' => $receiver->id,
                'parent_grn_id' => $data['parent_grn_id'] ?? null,
                'number' => sprintf('GRN-%s-%04d', now()->format('Y'), $sequence),
                'type' => $data['type'] ?? GrnType::RECEIPT,
                'received_at' => $data['received_at'],
                'notes' => $data['notes'] ?? null,
                'is_posted' => true,
            ]);

            $anyNonZero = false;
            $isAdjustment = ($grn->type === GrnType::ADJUSTMENT);

            foreach ($data['items'] as $row) {
                $poItem = $poItems->get((int) $row['po_item_id']);
                if (! $poItem) {
                    throw ValidationException::withMessages(['items' => 'Invalid PO item referenced.']);
                }

                $intact = (int) $row['qty_intact'];
                $damaged = (int) $row['qty_damaged'];

                if (! $isAdjustment && ($intact < 0 || $damaged < 0)) {
                    throw ValidationException::withMessages(['items' => 'Quantities cannot be negative.']);
                }

                if ($intact !== 0 || $damaged !== 0) {
                    $anyNonZero = true;
                }

                $currentTotal = $poItem->acceptedQuantity() + $poItem->damagedQuantity();
                $newTotal = $currentTotal + $intact + $damaged;
                $newIntact = $poItem->acceptedQuantity() + $intact;
                $newDamaged = $poItem->damagedQuantity() + $damaged;

                if ($newIntact < 0 || $newDamaged < 0) {
                    throw ValidationException::withMessages([
                        'items' => "Adjustment for {$poItem->description} would drop total intact or damaged quantity below zero.",
                    ]);
                }

                if ($newTotal > $poItem->quantity) {
                    $openQty = $poItem->openQuantity();
                    throw ValidationException::withMessages([
                        'items' => "Total received intact + damaged for '{$poItem->description}' exceeds open PO quantity ({$openQty}).",
                    ]);
                }

                if ($intact !== 0 || $damaged !== 0) {
                    $grn->items()->create([
                        'po_item_id' => $poItem->id,
                        'qty_intact' => $intact,
                        'qty_damaged' => $damaged,
                        'notes' => $row['notes'] ?? null,
                    ]);
                }
            }

            if (! $anyNonZero) {
                throw ValidationException::withMessages([
                    'items' => 'Enter at least one non-zero received or adjusted quantity.',
                ]);
            }

            $this->refreshPoStatus($po->fresh('items'));

            AuditService::record($receiver, 'grn.posted', $grn, null, [
                'po_id' => $po->id,
                'type' => $grn->type->value,
            ]);

            // PRD Page 25 edge case: if an invoice was already saved before this GRN, re-run 3-way match
            $po->invoices()
                ->whereIn('status', [InvoiceStatus::SUBMITTED->value, InvoiceStatus::DISCREPANCY_HOLD->value])
                ->whereNull('resolved_at')
                ->each(function ($invoice): void {
                    RunThreeWayMatch::dispatch($invoice)->afterCommit();
                });

            return $grn->load('items.poItem');
        });
    }

    private function refreshPoStatus(PurchaseOrder $po): void
    {
        if ($po->status === PoStatus::CANCELLED || $po->status === PoStatus::CLOSED) {
            return;
        }

        $totalOpen = $po->items->sum(fn (PoItem $item) => $item->openQuantity());
        $totalReceived = $po->items->sum(fn (PoItem $item) => $item->acceptedQuantity() + $item->damagedQuantity());

        if ($totalReceived === 0) {
            $po->update(['status' => PoStatus::ISSUED]);
        } elseif ($totalOpen === 0) {
            $po->update(['status' => PoStatus::FULLY_RECEIVED]);
        } else {
            $po->update(['status' => PoStatus::PARTIALLY_RECEIVED]);
        }
    }
}
