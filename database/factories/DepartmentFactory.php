<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Engineering',
            'Operations',
            'Marketing',
            'Facilities',
            'IT Infrastructure',
            'Supply Chain',
            'Research & Development',
        ]).' '.Str::upper(Str::random(2));

        return [
            'organization_id' => Organization::factory(),
            'name' => $name,
            'code' => Str::upper(Str::random(3)).fake()->unique()->numberBetween(10, 99),
            'quarterly_budget' => 50000.00,
            'approval_threshold' => 5000.00,
        ];
    }

    public function forOrganization(Organization $organization): static
    {
        return $this->state(['organization_id' => $organization->id]);
    }
}
