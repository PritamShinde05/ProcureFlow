<?php

use App\Enums\PoStatus;
use App\Enums\PrStatus;
use App\Models\Department;
use App\Models\Organization;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BudgetService;
use Carbon\CarbonImmutable;

test('organization calculates non-calendar fiscal quarter accurately in org timezone', function () {
    $org = Organization::factory()->create([
        'timezone' => 'America/New_York',
        'fiscal_quarter_start_month' => 4, // April fiscal start
    ]);

    // May 10 in NY is Q1 of fiscal year starting April
    $q = $org->currentFiscalQuarter(CarbonImmutable::parse('2026-05-10 14:00:00', 'UTC'));

    expect($q['year'])->toBe(2026);
    expect($q['quarter'])->toBe(1);

    // Feb 15, 2027 is Q4 of fiscal year 2026
    $q4 = $org->currentFiscalQuarter(CarbonImmutable::parse('2027-02-15 12:00:00', 'UTC'));
    expect($q4['year'])->toBe(2026);
    expect($q4['quarter'])->toBe(4);
});

test('remaining budget avoids double counting PRs that already converted into POs', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create(['quarterly_budget' => 20000.00]);
    $emp = User::factory()->employee($org, $dept)->create();
    $officer = User::factory()->procurementOfficer($org)->create();
    $vendor = Vendor::factory()->create();
    $q = $org->currentFiscalQuarter();

    // Approved PR without PO: reserves $3,000
    PurchaseRequisition::factory()->approved()->create([
        'organization_id' => $org->id,
        'department_id' => $dept->id,
        'requester_id' => $emp->id,
        'total' => 3000.00,
        'fiscal_year' => $q['year'],
        'fiscal_quarter' => $q['quarter'],
    ]);

    // PR that converted into an RFQ and awarded PO of $4,500 (not $5,000 PR est)
    $prWithPo = PurchaseRequisition::factory()->approved()->create([
        'organization_id' => $org->id,
        'department_id' => $dept->id,
        'requester_id' => $emp->id,
        'status' => PrStatus::PO_CREATED,
        'total' => 5000.00,
        'fiscal_year' => $q['year'],
        'fiscal_quarter' => $q['quarter'],
    ]);
    $rfq = Rfq::factory()->closed()->create([
        'organization_id' => $org->id,
        'purchase_requisition_id' => $prWithPo->id,
        'created_by' => $officer->id,
    ]);
    $quote = RfqQuote::factory()->create(['rfq_id' => $rfq->id, 'vendor_id' => $vendor->id, 'total' => 4500.00]);
    PurchaseOrder::factory()->create([
        'organization_id' => $org->id,
        'rfq_id' => $rfq->id,
        'rfq_quote_id' => $quote->id,
        'vendor_id' => $vendor->id,
        'created_by' => $officer->id,
        'total' => 4500.00,
        'status' => PoStatus::ISSUED,
    ]);

    $summary = app(BudgetService::class)->summary($dept);

    expect($summary['reserved'])->toBe('3000.00');
    expect($summary['spent'])->toBe('4500.00');
    expect($summary['committed'])->toBe('7500.00');
    expect($summary['remaining'])->toBe('12500.00');
});
