<?php

namespace Database\Factories;

use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrItem>
 */
class PrItemFactory extends Factory
{
    protected $model = PrItem::class;

    public function definition(): array
    {
        $qty = fake()->numberBetween(5, 20);
        $price = 100.00;

        return [
            'purchase_requisition_id' => PurchaseRequisition::factory(),
            'description' => fake()->words(3, true),
            'specifications' => fake()->sentence(6),
            'quantity' => $qty,
            'est_unit_price' => $price,
            'line_total' => $qty * $price,
        ];
    }
}
