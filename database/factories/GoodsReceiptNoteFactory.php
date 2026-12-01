<?php

namespace Database\Factories;

use App\Enums\GrnType;
use App\Models\GoodsReceiptNote;
use App\Models\Organization;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceiptNote>
 */
class GoodsReceiptNoteFactory extends Factory
{
    protected $model = GoodsReceiptNote::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'purchase_order_id' => fn (array $attrs) => PurchaseOrder::factory()->create(['organization_id' => $attrs['organization_id']])->id,
            'received_by' => fn (array $attrs) => User::factory()->create(['organization_id' => $attrs['organization_id']])->id,
            'parent_grn_id' => null,
            'number' => 'GRN-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'type' => GrnType::RECEIPT,
            'received_at' => now()->toDateString(),
            'notes' => 'Delivered in good condition.',
            'is_posted' => true,
        ];
    }
}
