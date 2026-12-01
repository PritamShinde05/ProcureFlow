<?php

namespace Database\Factories;

use App\Enums\EmailStatus;
use App\Enums\PoStatus;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'rfq_id' => fn (array $attrs) => Rfq::factory()->closed()->create(['organization_id' => $attrs['organization_id']])->id,
            'rfq_quote_id' => function (array $attrs) {
                return RfqQuote::factory()->create([
                    'rfq_id' => $attrs['rfq_id'],
                    'vendor_id' => $attrs['vendor_id'],
                ])->id;
            },
            'vendor_id' => Vendor::factory(),
            'created_by' => fn (array $attrs) => User::factory()->create([
                'organization_id' => $attrs['organization_id'],
                'role' => UserRole::PROCUREMENT_OFFICER,
            ])->id,
            'number' => 'PO-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'total' => 1500.00,
            'status' => PoStatus::ISSUED,
            'expected_delivery_date' => now()->addDays(7)->toDateString(),
            'delivery_terms' => 'FOB Destination',
            'email_status' => EmailStatus::PENDING,
        ];
    }
}
