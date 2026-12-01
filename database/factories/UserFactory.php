<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'department_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
            'remember_token' => Str::random(10),
        ];
    }

    public function orgAdmin(?Organization $org = null): static
    {
        return $this->state(fn () => [
            'organization_id' => $org?->id ?? Organization::factory(),
            'role' => UserRole::ORG_ADMIN,
        ]);
    }

    public function employee(?Organization $org = null, ?Department $dept = null): static
    {
        return $this->state(fn () => [
            'organization_id' => $org?->id ?? $dept?->organization_id ?? Organization::factory(),
            'department_id' => $dept?->id,
            'role' => UserRole::EMPLOYEE,
        ]);
    }

    public function departmentApprover(?Organization $org = null, ?Department $dept = null): static
    {
        return $this->state(fn () => [
            'organization_id' => $org?->id ?? $dept?->organization_id ?? Organization::factory(),
            'department_id' => $dept?->id,
            'role' => UserRole::DEPARTMENT_APPROVER,
        ]);
    }

    public function financeController(?Organization $org = null): static
    {
        return $this->state(fn () => [
            'organization_id' => $org?->id ?? Organization::factory(),
            'role' => UserRole::FINANCE_CONTROLLER,
        ]);
    }

    public function procurementOfficer(?Organization $org = null): static
    {
        return $this->state(fn () => [
            'organization_id' => $org?->id ?? Organization::factory(),
            'role' => UserRole::PROCUREMENT_OFFICER,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
