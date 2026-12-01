<?php

use App\Enums\InvoiceStatus;
use App\Enums\PoStatus;
use App\Enums\UserRole;
use App\Models\GoodsReceiptNote;
use App\Models\Organization;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Services\GoodsReceiptService;
use App\Services\InvoiceService;
use Illuminate\Validation\ValidationException;

function setupPoForMatching(float $tolerance = 2.00, int $qty = 10, float $unitPrice = 100.00): array
{
    $org = Organization::factory()->create(['matching_tolerance' => $tolerance]);
    $officer = User::factory()->procurementOfficer($org)->create();
    $finance = User::factory()->financeController($org)->create();
    $vendor = Vendor::factory()->create();

    $po = PurchaseOrder::factory()->create([
        'organization_id' => $org->id,
        'vendor_id' => $vendor->id,
        'created_by' => $officer->id,
        'total' => $qty * $unitPrice,
        'status' => PoStatus::ISSUED,
    ]);

    $poItem = PoItem::create([
        'purchase_order_id' => $po->id,
        'description' => 'Precision CNC Bearing',
        'quantity' => $qty,
        'unit_price' => $unitPrice,
        'line_total' => $qty * $unitPrice,
    ]);

    return compact('org', 'officer', 'finance', 'vendor', 'po', 'poItem');
}

test('GRN cannot exceed open PO quantity, supports partial receipts, and posted GRNs are immutable', function () {
    ['officer' => $officer, 'po' => $po, 'poItem' => $poItem] = setupPoForMatching(2.00, 10, 100.00);
    $grnService = app(GoodsReceiptService::class);

    // Receive 6 intact
    $grn1 = $grnService->recordReceipt($po, $officer, [
        'received_at' => now()->toDateString(),
        'items' => [['po_item_id' => $poItem->id, 'qty_intact' => 6, 'qty_damaged' => 0]],
    ]);
    expect($po->fresh()->status)->toBe(PoStatus::PARTIALLY_RECEIVED);
    expect($poItem->fresh()->openQuantity())->toBe(4);

    // Attempting to receive 5 more (6 + 5 > 10) fails
    expect(fn () => $grnService->recordReceipt($po, $officer, [
        'received_at' => now()->toDateString(),
        'items' => [['po_item_id' => $poItem->id, 'qty_intact' => 5, 'qty_damaged' => 0]],
    ]))->toThrow(ValidationException::class);

    // Receive remaining 4 intact -> FULLY_RECEIVED
    $grnService->recordReceipt($po, $officer, [
        'received_at' => now()->toDateString(),
        'items' => [['po_item_id' => $poItem->id, 'qty_intact' => 4, 'qty_damaged' => 0]],
    ]);
    expect($po->fresh()->status)->toBe(PoStatus::FULLY_RECEIVED);

    // Posted GRN is immutable
    expect(fn () => $grn1->update(['notes' => 'Tampered']))->toThrow(LogicException::class);
    expect(fn () => $grn1->delete())->toThrow(LogicException::class);
});

test('three-way matching enforces 2% tolerance on unit price, excludes damaged items, and prevents cumulative over-billing', function () {
    ['officer' => $officer, 'finance' => $finance, 'vendor' => $vendor, 'po' => $po, 'poItem' => $poItem] = setupPoForMatching(2.00, 10, 100.00);
    $grnService = app(GoodsReceiptService::class);
    $invoiceService = app(InvoiceService::class);

    // Receive 8 intact + 2 damaged -> accepted = 8
    $grnService->recordReceipt($po, $officer, [
        'received_at' => now()->toDateString(),
        'items' => [['po_item_id' => $poItem->id, 'qty_intact' => 8, 'qty_damaged' => 2]],
    ]);

    // Invoice #1: qty 5 at +1.9% price ($101.90) -> APPROVED_FOR_PAYMENT
    $invPass = $invoiceService->submit($po, $vendor, [
        'invoice_number' => 'INV-PASS-1',
        'items' => [['po_item_id' => $poItem->id, 'quantity' => 5, 'unit_price' => 101.90]],
    ]);
    expect($invPass->fresh()->status)->toBe(InvoiceStatus::APPROVED_FOR_PAYMENT);

    // Invoice #2: qty 3 at +2.1% price ($102.10) -> DISCREPANCY_HOLD (price exceeds 2%)
    $invPriceHold = $invoiceService->submit($po, $vendor, [
        'invoice_number' => 'INV-HOLD-PRICE',
        'items' => [['po_item_id' => $poItem->id, 'quantity' => 3, 'unit_price' => 102.10]],
    ]);
    expect($invPriceHold->fresh()->status)->toBe(InvoiceStatus::DISCREPANCY_HOLD);
    expect($invPriceHold->fresh()->discrepancy_reason)->toContain('exceeding 2.00% tolerance');

    // Finance Controller rejects price-hold invoice so its 3 qty does not block valid resubmission
    $this->actingAs($officer, 'web')
        ->post(route('invoices.resolve', $invPriceHold), [
            'action' => 'reject',
            'resolution_note' => 'Officer must not resolve.',
        ])
        ->assertForbidden();

    $this->actingAs($finance, 'web')
        ->post(route('invoices.resolve', $invPriceHold), [
            'action' => 'reject',
            'resolution_note' => 'Unit price exceeds contracted 2% tolerance.',
        ])
        ->assertRedirect();
    expect($invPriceHold->fresh()->status)->toBe(InvoiceStatus::REJECTED);

    // Invoice #3: qty 4 (5 + 4 = 9 > 8 intact; 2 damaged excluded) -> DISCREPANCY_HOLD
    $invQtyHold = $invoiceService->submit($po, $vendor, [
        'invoice_number' => 'INV-HOLD-QTY',
        'items' => [['po_item_id' => $poItem->id, 'quantity' => 4, 'unit_price' => 100.00]],
    ]);
    expect($invQtyHold->fresh()->status)->toBe(InvoiceStatus::DISCREPANCY_HOLD);
    expect($invQtyHold->fresh()->discrepancy_reason)->toContain('2 damaged units excluded');
});

test('recording a GRN after a held invoice automatically re-runs matching and approves once accepted goods arrive', function () {
    ['officer' => $officer, 'vendor' => $vendor, 'po' => $po, 'poItem' => $poItem] = setupPoForMatching(2.00, 10, 100.00);
    $grnService = app(GoodsReceiptService::class);
    $invoiceService = app(InvoiceService::class);

    // Invoice submitted before any GRN -> held (accepted = 0)
    $invoice = $invoiceService->submit($po, $vendor, [
        'invoice_number' => 'INV-EARLY-1',
        'items' => [['po_item_id' => $poItem->id, 'quantity' => 10, 'unit_price' => 100.00]],
    ]);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::DISCREPANCY_HOLD);

    // Later, warehouse records full intact GRN -> RunThreeWayMatch re-runs and approves
    $grnService->recordReceipt($po, $officer, [
        'received_at' => now()->toDateString(),
        'items' => [['po_item_id' => $poItem->id, 'qty_intact' => 10, 'qty_damaged' => 0]],
    ]);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::APPROVED_FOR_PAYMENT);
});
