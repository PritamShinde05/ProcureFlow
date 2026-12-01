<?php

namespace Database\Factories;

use App\Enums\KycStatus;
use App\Enums\PrStatus;
use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rfq>
 */
class RfqFactory extends Factory
{
    protected $model = Rfq::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'purchase_requisition_id' => function (array $attrs) {
                $orgId = $attrs['organization_id'];
                $dept = Department::factory()->create(['organization_id' => $orgId]);
                $requester = User::factory()->create([
                    'organization_id' => $orgId,
                    'department_id' => $dept->id,
                    'role' => UserRole::EMPLOYEE,
                ]);
                $pr = PurchaseRequisition::factory()->approved()->create([
                    'organization_id' => $orgId,
                    'department_id' => $dept->id,
                    'requester_id' => $requester->id,
                    'status' => PrStatus::RFQ_CREATED,
                    'total' => 2000.00,
                ]);
                PrItem::factory()->create([
                    'purchase_requisition_id' => $pr->id,
                    'description' => 'Industrial Component Set',
                    'quantity' => 10,
                    'est_unit_price' => 200.00,
                    'line_total' => 2000.00,
                ]);

                return $pr->id;
            },
            'created_by' => function (array $attrs) {
                return User::factory()->create([
                    'organization_id' => $attrs['organization_id'],
                    'role' => UserRole::PROCUREMENT_OFFICER,
                ])->id;
            },
            'number' => 'RFQ-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'title' => fake()->sentence(4),
            'specifications' => fake()->sentence(8),
            'delivery_terms' => 'FOB Destination, Net 30',
            'deadline_at' => now()->addDays(2),
            'deadline_extended_count' => 0,
            'status' => RfqStatus::OPEN,
        ];
    }

    public function open(): static
    {
        return $this->state([
            'status' => RfqStatus::OPEN,
            'deadline_at' => now()->addDays(2),
        ]);
    }

    public function closed(): static
    {
        return $this->state([
            'status' => RfqStatus::CLOSED,
            'deadline_at' => now()->subHour(),
        ]);
    }

    public function withQuotes(int $count = 3): static
    {
        return $this->afterCreating(function (Rfq $rfq) use ($count): void {
            $rfq->loadMissing('purchaseRequisition.items');
            $prItems = $rfq->purchaseRequisition->items;

            for ($i = 0; $i < $count; $i++) {
                $vendor = Vendor::factory()->create();
                OrganizationVendor::create([
                    'organization_id' => $rfq->organization_id,
                    'vendor_id' => $vendor->id,
                    'kyc_status' => KycStatus::VERIFIED,
                    'verified_at' => now(),
                ]);
                $rfq->vendors()->attach($vendor->id, ['invited_at' => now()->subDay()]);

                $total = '0.00';
                $quote = RfqQuote::create([
                    'rfq_id' => $rfq->id,
                    'vendor_id' => $vendor->id,
                    'total' => 0.00,
                    'delivery_days' => 5 + ($i * 2),
                    'validity_days' => 30,
                    'status' => QuoteStatus::SUBMITTED,
                    'submitted_at' => now()->subHours(2),
                ]);

                foreach ($prItems as $prItem) {
                    $unitPrice = number_format(150 + ($i * 25), 2, '.', '');
                    $lineTotal = bcmul((string) $prItem->quantity, $unitPrice, 2);
                    $total = bcadd($total, $lineTotal, 2);

                    $quote->items()->create([
                        'pr_item_id' => $prItem->id,
                        'quantity' => $prItem->quantity,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ]);
                }

                $quote->update(['total' => $total]);
            }
        });
    }
}
