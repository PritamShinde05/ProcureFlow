<?php

use App\Models\Department;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Models\Vendor;

test('organization A user cannot access organization B requisitions, departments, purchase orders, or vendors', function () {
    $orgA = Organization::factory()->create(['name' => 'Org Alpha']);
    $orgB = Organization::factory()->create(['name' => 'Org Beta']);

    $deptA = Department::factory()->forOrganization($orgA)->create();
    $deptB = Department::factory()->forOrganization($orgB)->create();

    $adminA = User::factory()->orgAdmin($orgA)->create(['department_id' => $deptA->id]);
    $employeeA = User::factory()->employee($orgA, $deptA)->create();
    $employeeB = User::factory()->employee($orgB, $deptB)->create();

    $prB = PurchaseRequisition::factory()->create([
        'organization_id' => $orgB->id,
        'department_id' => $deptB->id,
        'requester_id' => $employeeB->id,
    ]);

    $poB = PurchaseOrder::factory()->create([
        'organization_id' => $orgB->id,
    ]);

    $vendorB = Vendor::factory()->create();
    $orgVendorB = OrganizationVendor::factory()->verified()->create([
        'organization_id' => $orgB->id,
        'vendor_id' => $vendorB->id,
    ]);

    $this->actingAs($employeeA, 'web')
        ->get(route('requisitions.show', $prB))
        ->assertNotFound();

    $this->actingAs($adminA, 'web')
        ->get(route('admin.departments.edit', $deptB))
        ->assertNotFound();

    $this->actingAs($adminA, 'web')
        ->get(route('purchase-orders.show', $poB))
        ->assertNotFound();

    $this->actingAs($adminA, 'web')
        ->get(route('admin.vendors.show', $orgVendorB))
        ->assertNotFound();
});

test('non-admin roles cannot access organization admin endpoints', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create();
    $employee = User::factory()->employee($org, $dept)->create();
    $officer = User::factory()->procurementOfficer($org)->create();

    $this->actingAs($employee, 'web')
        ->get(route('admin.users.index'))
        ->assertForbidden();

    $this->actingAs($officer, 'web')
        ->get(route('admin.settings.edit'))
        ->assertForbidden();
});
