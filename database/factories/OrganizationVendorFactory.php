<?php

namespace Database\Factories;

use App\Enums\KycStatus;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationVendor>
 */
class OrganizationVendorFactory extends Factory
{
    protected $model = OrganizationVendor::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'vendor_id' => Vendor::factory(),
            'kyc_status' => KycStatus::PENDING,
            'rejection_reason' => null,
            'rating_notes' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'kyc_status' => KycStatus::VERIFIED,
            'verified_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Missing valid tax certificate.'): static
    {
        return $this->state([
            'kyc_status' => KycStatus::REJECTED,
            'rejection_reason' => $reason,
        ]);
    }
}
