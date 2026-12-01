<?php

namespace Database\Factories;

use App\Enums\PrStatus;
use App\Models\Department;
use App\Models\Organization;
use App\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequisition>
 */
class PurchaseRequisitionFactory extends Factory
{
    protected $model = PurchaseRequisition::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'department_id' => Department::factory(),
            'requester_id' => User::factory(),
            'approver_id' => null,
            'number' => 'PR-'.now()->format('Y').'-'.fake()->unique()->numerify('####'),
            'title' => fake()->sentence(4),
            'justification' => fake()->sentence(10),
            'status' => PrStatus::DRAFT,
            'total' => 1000.00,
            'fiscal_year' => now()->year,
            'fiscal_quarter' => (int) ceil(now()->month / 3),
        ];
    }

    public function approved(): static
    {
        return $this->state([
            'status' => PrStatus::APPROVED,
            'submitted_at' => now()->subDay(),
            'decided_at' => now()->subHours(12),
        ]);
    }
}
