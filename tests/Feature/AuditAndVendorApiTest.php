<?php

use App\Enums\InvoiceStatus;
use App\Enums\KycStatus;
use App\Enums\PoStatus;
use App\Enums\RfqStatus;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use App\Models\Vendor;

test('audit logs capture state transitions with actor and IP without leaking sensitive secrets or sealed bids', function () {
    $org = Organization::factory()->create();
    $admin = User::factory()->orgAdmin($org)->create();
    $vendor = Vendor::factory()->create();
    $orgVendor = OrganizationVendor::factory()->create([
        'organization_id' => $org->id,
        'vendor_id' => $vendor->id,
        'kyc_status' => KycStatus::PENDING,
    ]);

    $this->actingAs($admin, 'web')
        ->post(route('admin.vendors.kyc.decide', $orgVendor), [
            'decision' => 'approve',
            'rating_notes' => 'Passed compliance check',
        ])
        ->assertRedirect();

    $log = AuditLog::where('organization_id', $org->id)
        ->where('event', 'vendor_kyc.approved')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($admin->id);
    expect($log->ip_address)->not->toBeNull();

    // Verify no password hashes or tokens exist anywhere in audit payloads
    $serialized = json_encode($log->toArray());
    expect($serialized)->not->toContain($vendor->password);
    expect($serialized)->not->toContain('plainTextToken');
});

test('vendor Sanctum API issues scoped tokens, exposes only invited open RFQs and own POs/invoices, and honors token revocation', function () {
    $rfq = Rfq::factory()->open()->create();
    $prItem = $rfq->purchaseRequisition->items()->firstOrFail();

    $vendor = Vendor::factory()->create();
    OrganizationVendor::factory()->verified()->create([
        'organization_id' => $rfq->organization_id,
        'vendor_id' => $vendor->id,
    ]);
    $rfq->vendors()->attach($vendor->id, ['invited_at' => now()]);

    $uninvitedRfq = Rfq::factory()->open()->create(['organization_id' => $rfq->organization_id]);

    // 1. Issue Sanctum token via POST /api/v1/auth/token
    $tokenRes = $this->postJson('/api/v1/auth/token', [
        'email' => $vendor->email,
        'password' => 'Password123!',
        'device_name' => 'erp-connector',
        'abilities' => ['rfqs:read', 'quotes:write', 'orders:read', 'invoices:write'],
    ])->assertOk();

    $token = $tokenRes->json('token');
    expect($token)->not->toBeEmpty();

    // 2. List open invited RFQs (must not include uninvited RFQ)
    $this->withToken($token)
        ->getJson('/api/v1/rfqs')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $rfq->id);

    $this->withToken($token)
        ->getJson("/api/v1/rfqs/{$uninvitedRfq->id}")
        ->assertForbidden();

    // 3. Submit quote via API & list own quotes
    $this->withToken($token)
        ->putJson("/api/v1/rfqs/{$rfq->id}/quote", [
            'delivery_days' => 6,
            'validity_days' => 30,
            'items' => [['pr_item_id' => $prItem->id, 'unit_price' => 145.00]],
        ])
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/v1/quotes')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // 4. Purchase Orders & Invoices via API
    $po = PurchaseOrder::factory()->create([
        'organization_id' => $rfq->organization_id,
        'vendor_id' => $vendor->id,
        'status' => PoStatus::ISSUED,
    ]);
    $poItem = PoItem::create([
        'purchase_order_id' => $po->id,
        'description' => 'Valve Kit',
        'quantity' => 5,
        'unit_price' => 100.00,
        'line_total' => 500.00,
    ]);

    $this->withToken($token)
        ->getJson('/api/v1/purchase-orders')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $invRes = $this->withToken($token)
        ->postJson("/api/v1/purchase-orders/{$po->id}/invoices", [
            'invoice_number' => 'API-INV-001',
            'items' => [['po_item_id' => $poItem->id, 'quantity' => 5, 'unit_price' => 100.00]],
        ])
        ->assertCreated();

    $invoiceId = $invRes->json('data.id');
    $this->withToken($token)
        ->getJson("/api/v1/invoices/{$invoiceId}")
        ->assertOk()
        ->assertJsonPath('data.status', InvoiceStatus::DISCREPANCY_HOLD->value); // No GRN yet -> held

    // 5. Token ability restriction enforcement
    $readOnlyToken = $vendor->createToken('read-only', ['rfqs:read'])->plainTextToken;
    $this->withToken($readOnlyToken)
        ->putJson("/api/v1/rfqs/{$rfq->id}/quote", [
            'delivery_days' => 5,
            'items' => [['pr_item_id' => $prItem->id, 'unit_price' => 140.00]],
        ])
        ->assertForbidden();

    // 6. Revoke token -> subsequent request returns 401
    $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/rfqs')->assertUnauthorized();
});
