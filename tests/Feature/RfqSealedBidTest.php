<?php

use App\Enums\KycStatus;
use App\Enums\PrStatus;
use App\Enums\RfqStatus;
use App\Jobs\CloseExpiredRfqs;
use App\Models\Department;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;

test('procurement officer and finance controller cannot view sealed quotes before deadline', function () {
    $rfq = Rfq::factory()->open()->withQuotes(3)->create();
    $org = $rfq->organization;
    $officer = User::factory()->procurementOfficer($org)->create();
    $finance = User::factory()->financeController($org)->create();

    $quote = $rfq->quotes()->firstOrFail();

    $this->actingAs($officer, 'web')
        ->get(route('rfqs.compare', $rfq))
        ->assertForbidden();

    $this->actingAs($finance, 'web')
        ->get(route('rfqs.compare', $rfq))
        ->assertForbidden();

    $this->actingAs($officer, 'web')
        ->getJson(route('rfqs.quotes.index', $rfq))
        ->assertForbidden();

    // Even the show page must not expose sealed bid prices prior to deadline
    $showResponse = $this->actingAs($officer, 'web')->get(route('rfqs.show', $rfq));
    $showResponse->assertOk();
    $showResponse->assertDontSee((string) number_format((float) $quote->total, 2));

    // After deadline passes, scheduler job closes RFQ and comparison reveals quotes
    $this->travel(49)->hours();
    (new CloseExpiredRfqs())->handle();

    expect($rfq->fresh()->status)->toBe(RfqStatus::CLOSED);

    $this->actingAs($officer, 'web')
        ->get(route('rfqs.compare', $rfq))
        ->assertOk()
        ->assertSee(number_format((float) $quote->total, 2));

    $this->actingAs($officer, 'web')
        ->getJson(route('rfqs.quotes.index', $rfq))
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

test('vendor can update own quote before deadline, cannot see competitor quotes, and late quote is rejected with 422', function () {
    $rfq = Rfq::factory()->open()->create([
        'deadline_at' => now()->addHours(30),
    ]);
    $prItem = $rfq->purchaseRequisition->items()->firstOrFail();

    $vendorA = Vendor::factory()->create();
    $vendorB = Vendor::factory()->create();
    foreach ([$vendorA, $vendorB] as $v) {
        OrganizationVendor::factory()->verified()->create([
            'organization_id' => $rfq->organization_id,
            'vendor_id' => $v->id,
        ]);
        $rfq->vendors()->attach($v->id, ['invited_at' => now()]);
    }

    // Vendor A submits initial quote via API
    $tokenA = $vendorA->createToken('test', ['rfqs:read', 'quotes:write'])->plainTextToken;
    $this->withToken($tokenA)->putJson("/api/v1/rfqs/{$rfq->id}/quote", [
        'delivery_days' => 10,
        'validity_days' => 30,
        'items' => [['pr_item_id' => $prItem->id, 'unit_price' => 120.00]],
    ])->assertOk();

    // Vendor A updates own quote -> still 1 quote row (upsert)
    $this->withToken($tokenA)->putJson("/api/v1/rfqs/{$rfq->id}/quote", [
        'delivery_days' => 7,
        'validity_days' => 30,
        'items' => [['pr_item_id' => $prItem->id, 'unit_price' => 110.00]],
    ])->assertOk();

    expect(RfqQuote::where('rfq_id', $rfq->id)->where('vendor_id', $vendorA->id)->count())->toBe(1);

    // Vendor B API /rfqs/{id} must not leak Vendor A's quote
    $tokenB = $vendorB->createToken('test', ['rfqs:read', 'quotes:write'])->plainTextToken;
    $vendorBResponse = $this->withToken($tokenB)->getJson("/api/v1/rfqs/{$rfq->id}");
    $vendorBResponse->assertOk();
    expect($vendorBResponse->json('data.my_quote'))->toBeNull();
    $vendorBResponse->assertDontSee('110.00');

    // Travel 1 second past deadline -> Vendor B quote rejected with 422
    $this->travelTo($rfq->deadline_at->copy()->addSecond());

    $this->withToken($tokenB)->putJson("/api/v1/rfqs/{$rfq->id}/quote", [
        'delivery_days' => 5,
        'validity_days' => 30,
        'items' => [['pr_item_id' => $prItem->id, 'unit_price' => 95.00]],
    ])->assertStatus(422);
});

test('unapproved PR cannot create RFQ, 1-to-1 PR-to-RFQ enforced, and zero-bid RFQ allows one deadline extension', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create();
    $officer = User::factory()->procurementOfficer($org)->create();

    $draftPr = PurchaseRequisition::factory()->create([
        'organization_id' => $org->id,
        'department_id' => $dept->id,
        'status' => PrStatus::DRAFT,
    ]);
    $this->actingAs($officer, 'web')->get(route('rfqs.create', $draftPr))->assertNotFound();

    // Zero-bid closed RFQ extension limit (max 1)
    $vendors = Vendor::factory()->count(3)->create();
    foreach ($vendors as $v) {
        OrganizationVendor::factory()->verified()->create(['organization_id' => $org->id, 'vendor_id' => $v->id]);
    }
    $approvedPr = PurchaseRequisition::factory()->approved()->create([
        'organization_id' => $org->id,
        'department_id' => $dept->id,
    ]);
    PrItem::factory()->create(['purchase_requisition_id' => $approvedPr->id]);

    $this->actingAs($officer, 'web')->post(route('rfqs.store', $approvedPr), [
        'title' => 'Zero Bid RFQ',
        'deadline_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'vendor_ids' => $vendors->pluck('id')->all(),
    ])->assertRedirect();

    $rfq = Rfq::where('purchase_requisition_id', $approvedPr->id)->firstOrFail();

    // Duplicate RFQ for same PR blocked (404 on create form)
    $this->actingAs($officer, 'web')->get(route('rfqs.create', $approvedPr))->assertNotFound();

    $this->travel(3)->days();
    (new CloseExpiredRfqs())->handle();
    expect($rfq->fresh()->status)->toBe(RfqStatus::CLOSED);

    // 1st extension allowed
    $this->actingAs($officer, 'web')->post(route('rfqs.extend-deadline', $rfq), [
        'deadline_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
    ])->assertRedirect();

    expect($rfq->fresh()->deadline_extended_count)->toBe(1);
    expect($rfq->fresh()->status)->toBe(RfqStatus::OPEN);

    // Close again; 2nd extension forbidden
    $this->travel(3)->days();
    (new CloseExpiredRfqs())->handle();
    $this->actingAs($officer, 'web')->post(route('rfqs.extend-deadline', $rfq), [
        'deadline_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
    ])->assertForbidden();
});
