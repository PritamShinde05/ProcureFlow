<?php

use App\Enums\KycStatus;
use App\Enums\PrStatus;
use App\Models\Department;
use App\Models\KycDocument;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

test('vendor uploads KYC document to private disk and unauthorized users cannot download it', function () {
    Storage::fake('private');

    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();
    $adminA = User::factory()->orgAdmin($orgA)->create();
    $adminB = User::factory()->orgAdmin($orgB)->create();

    $vendor = Vendor::factory()->create();
    $orgVendor = OrganizationVendor::factory()->create([
        'organization_id' => $orgA->id,
        'vendor_id' => $vendor->id,
        'kyc_status' => KycStatus::PENDING,
    ]);

    $file = UploadedFile::fake()->create('w9-certificate.pdf', 120, 'application/pdf');

    $this->actingAs($vendor, 'vendor')
        ->post(route('vendor.kyc.upload', $orgVendor), [
            'type' => 'TAX_REGISTRATION',
            'document' => $file,
        ])
        ->assertRedirect();

    $doc = KycDocument::where('organization_vendor_id', $orgVendor->id)->firstOrFail();
    Storage::disk('private')->assertExists($doc->file_path);

    $signedUrl = URL::signedRoute('files.kyc', ['document' => $doc->id]);

    // Unauthenticated blocked
    $this->get($signedUrl)->assertForbidden();

    // Other organization admin blocked (scope returns 404 or 403)
    $responseOrgB = $this->actingAs($adminB, 'web')->get($signedUrl);
    expect(in_array($responseOrgB->status(), [403, 404], true))->toBeTrue();

    // Owning org admin can download
    $this->actingAs($adminA, 'web')->get($signedUrl)->assertOk();
});

test('unverified vendor cannot be invited to an RFQ while org admin KYC approval unlocks invitation', function () {
    $org = Organization::factory()->create();
    $dept = Department::factory()->forOrganization($org)->create();
    $admin = User::factory()->orgAdmin($org)->create();
    $officer = User::factory()->procurementOfficer($org)->create();

    $pr = PurchaseRequisition::factory()->approved()->create([
        'organization_id' => $org->id,
        'department_id' => $dept->id,
        'status' => PrStatus::APPROVED,
    ]);

    $verifiedVendors = Vendor::factory()->count(2)->create();
    foreach ($verifiedVendors as $v) {
        OrganizationVendor::factory()->verified()->create([
            'organization_id' => $org->id,
            'vendor_id' => $v->id,
        ]);
    }

    $pendingVendor = Vendor::factory()->create();
    $pendingLink = OrganizationVendor::factory()->create([
        'organization_id' => $org->id,
        'vendor_id' => $pendingVendor->id,
        'kyc_status' => KycStatus::PENDING,
    ]);

    $vendorIds = $verifiedVendors->pluck('id')->push($pendingVendor->id)->all();

    $this->actingAs($officer, 'web')
        ->post(route('rfqs.store', $pr), [
            'title' => 'Blocked Unverified Test',
            'deadline_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'vendor_ids' => $vendorIds,
        ])
        ->assertSessionHasErrors(['vendor_ids']);

    // Org Admin approves pending vendor KYC
    $this->actingAs($admin, 'web')
        ->post(route('admin.vendors.kyc.decide', $pendingLink), [
            'decision' => 'approve',
            'rating_notes' => 'Verified business license.',
        ])
        ->assertRedirect();

    expect($pendingLink->fresh()->kyc_status)->toBe(KycStatus::VERIFIED);

    // Now RFQ creation succeeds
    $this->actingAs($officer, 'web')
        ->post(route('rfqs.store', $pr), [
            'title' => 'Verified Vendor RFQ',
            'deadline_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'vendor_ids' => $vendorIds,
        ])
        ->assertRedirect();
});
