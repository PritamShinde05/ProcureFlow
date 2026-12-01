<?php

use App\Enums\PrStatus;
use App\Models\Department;
use App\Models\Organization;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Services\BudgetService;

test('employee can save draft PR without consuming department budget', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create(['quarterly_budget' => 10000.00, 'approval_threshold' => 2500.00]);
    $employee = User::factory()->employee($org, $dept)->create();

    $this->actingAs($employee, 'web')
        ->post(route('requisitions.store'), [
            'title' => 'Oscilloscope Draft',
            'justification' => 'Bench diagnostics',
            'action' => 'draft',
            'items' => [
                ['description' => 'Digital Oscilloscope', 'quantity' => 2, 'est_unit_price' => 1500.00],
            ],
        ])
        ->assertRedirect();

    $pr = PurchaseRequisition::where('requester_id', $employee->id)->firstOrFail();
    expect($pr->status)->toBe(PrStatus::DRAFT);
    expect($pr->total)->toBe('3000.00');
    expect(app(BudgetService::class)->remainingBudget($dept))->toBe('10000.00');
});

test('submitting a PR exceeding remaining department budget is rejected', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create(['quarterly_budget' => 5000.00, 'approval_threshold' => 2000.00]);
    $employee = User::factory()->employee($org, $dept)->create();
    User::factory()->financeController($org)->create();

    $response = $this->actingAs($employee, 'web')
        ->post(route('requisitions.store'), [
            'title' => 'Overbudget Server',
            'justification' => 'Too expensive for current quarter',
            'action' => 'submit',
            'items' => [
                ['description' => 'Rack Server', 'quantity' => 1, 'est_unit_price' => 6000.00],
            ],
        ]);

    $response->assertSessionHasErrors(['budget']);
    expect(PurchaseRequisition::where('title', 'Overbudget Server')->count())->toBe(0);
});

test('PR at or below department threshold routes to department approver while above threshold routes to finance controller', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create(['quarterly_budget' => 50000.00, 'approval_threshold' => 3000.00]);
    $employee = User::factory()->employee($org, $dept)->create();
    $deptApprover = User::factory()->departmentApprover($org, $dept)->create();
    $finance = User::factory()->financeController($org)->create();

    // <= threshold (3000.00) -> Department Approver
    $this->actingAs($employee, 'web')->post(route('requisitions.store'), [
        'title' => 'Within Dept Threshold',
        'justification' => 'Routine lab tools',
        'action' => 'submit',
        'items' => [['description' => 'Power Supply', 'quantity' => 3, 'est_unit_price' => 1000.00]],
    ])->assertRedirect();

    $prSmall = PurchaseRequisition::where('title', 'Within Dept Threshold')->firstOrFail();
    expect($prSmall->approver_id)->toBe($deptApprover->id);

    // Finance Controller cannot approve small PR if dept approver is assigned? Wait — Finance Controller CAN view/act per policy or dept approver acts; verify dept approver approves small PR
    $this->actingAs($deptApprover, 'web')
        ->post(route('approvals.approve', $prSmall))
        ->assertRedirect(route('approvals.index'));
    expect($prSmall->fresh()->status)->toBe(PrStatus::APPROVED);

    // > threshold (4000.00) -> Finance Controller; Department Approver blocked from approving
    $this->actingAs($employee, 'web')->post(route('requisitions.store'), [
        'title' => 'Above Dept Threshold',
        'justification' => 'Capital equipment',
        'action' => 'submit',
        'items' => [['description' => 'Thermal Chamber', 'quantity' => 1, 'est_unit_price' => 4000.00]],
    ])->assertRedirect();

    $prLarge = PurchaseRequisition::where('title', 'Above Dept Threshold')->firstOrFail();
    expect($prLarge->approver_id)->toBe($finance->id);

    $this->actingAs($deptApprover, 'web')
        ->post(route('approvals.approve', $prLarge))
        ->assertForbidden();

    $this->actingAs($finance, 'web')
        ->post(route('approvals.approve', $prLarge))
        ->assertRedirect(route('approvals.index'));
    expect($prLarge->fresh()->status)->toBe(PrStatus::APPROVED);
});

test('approver cannot self-approve own PR and cancelling an approved PR releases reserved budget', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create(['quarterly_budget' => 15000.00, 'approval_threshold' => 5000.00]);
    $approver1 = User::factory()->departmentApprover($org, $dept)->create();
    $finance = User::factory()->financeController($org)->create();

    $this->actingAs($approver1, 'web')->post(route('requisitions.store'), [
        'title' => 'Approver Own Request',
        'justification' => 'Department equipment',
        'action' => 'submit',
        'items' => [['description' => 'Bench Vice', 'quantity' => 2, 'est_unit_price' => 1000.00]],
    ])->assertRedirect();

    $pr = PurchaseRequisition::where('title', 'Approver Own Request')->firstOrFail();
    expect($pr->approver_id)->toBe($finance->id);

    // Self-approval explicitly denied
    $this->actingAs($approver1, 'web')
        ->post(route('approvals.approve', $pr))
        ->assertForbidden();

    // Finance approves, reserving $2,000
    $this->actingAs($finance, 'web')->post(route('approvals.approve', $pr));
    expect(app(BudgetService::class)->remainingBudget($dept))->toBe('13000.00');

    // Requester cancels approved PR -> budget released back to $15,000
    $this->actingAs($approver1, 'web')
        ->post(route('requisitions.cancel', $pr))
        ->assertRedirect();

    expect($pr->fresh()->status)->toBe(PrStatus::CANCELLED);
    expect(app(BudgetService::class)->remainingBudget($dept))->toBe('15000.00');
});
