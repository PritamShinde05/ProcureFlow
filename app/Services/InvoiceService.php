<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Jobs\NotifyVendor;
use App\Jobs\RunThreeWayMatch;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function submit(PurchaseOrder $po, Vendor $vendor, array $data, ?UploadedFile $pdfFile = null): VendorInvoice
    {
        return DB::transaction(function () use ($po, $vendor, $data, $pdfFile): VendorInvoice {
            if ($po->vendor_id !== $vendor->id) {
                abort(403, 'You can only invoice your own purchase orders.');
            }

            $po->loadMissing('items');
            $poItems = $po->items->keyBy('id');

            $pdfPath = $pdfFile ? $pdfFile->store("invoices/{$po->organization_id}/{$po->id}", 'private') : null;

            $invoice = VendorInvoice::create([
                'organization_id' => $po->organization_id,
                'purchase_order_id' => $po->id,
                'vendor_id' => $vendor->id,
                'invoice_number' => $data['invoice_number'],
                'total' => '0.00',
                'status' => InvoiceStatus::SUBMITTED,
                'pdf_path' => $pdfPath,
                'resubmission_of_id' => $data['resubmission_of_id'] ?? null,
            ]);

            $total = '0.00';
            foreach ($data['items'] as $row) {
                $poItem = $poItems->get((int) $row['po_item_id']);
                if (! $poItem) {
                    throw ValidationException::withMessages(['items' => 'Invalid PO line item.']);
                }

                $qty = (int) $row['quantity'];
                $unitPrice = number_format((float) $row['unit_price'], 2, '.', '');
                $lineTotal = bcmul((string) $qty, $unitPrice, 2);
                $total = bcadd($total, $lineTotal, 2);

                $invoice->items()->create([
                    'po_item_id' => $poItem->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
            }

            $invoice->update(['total' => $total]);

            AuditService::record($vendor, 'vendor_invoice.submitted', $invoice, null, [
                'invoice_number' => $invoice->invoice_number,
                'total' => $total,
            ], $po->organization_id);

            RunThreeWayMatch::dispatch($invoice)->afterCommit();

            return $invoice->fresh('items');
        });
    }

    public function resolveHold(VendorInvoice $invoice, User $controller, string $action, string $note): VendorInvoice
    {
        return DB::transaction(function () use ($invoice, $controller, $action, $note): VendorInvoice {
            $invoice = VendorInvoice::lockForUpdate()->with('vendor')->findOrFail($invoice->id);

            if ($invoice->status !== InvoiceStatus::DISCREPANCY_HOLD) {
                throw ValidationException::withMessages([
                    'status' => 'Only invoices on discrepancy hold can be resolved.',
                ]);
            }

            $oldStatus = $invoice->status->value;
            $newStatus = $action === 'approve'
                ? InvoiceStatus::APPROVED_FOR_PAYMENT
                : InvoiceStatus::REJECTED;

            $prefix = $action === 'request_correction' ? 'Correction requested: ' : '';

            $invoice->update([
                'status' => $newStatus,
                'resolved_by' => $controller->id,
                'resolution_note' => $prefix.$note,
                'resolved_at' => now(),
            ]);

            AuditService::record($controller, 'invoice.hold_resolved', $invoice, ['status' => $oldStatus], [
                'status' => $newStatus->value,
                'action' => $action,
                'resolution_note' => $prefix.$note,
            ]);

            NotifyVendor::dispatch($invoice->vendor, 'invoice_outcome', ['invoice_id' => $invoice->id])->afterCommit();

            return $invoice->fresh(['items', 'resolver']);
        });
    }
}
