<?php

namespace Database\Factories;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'company_name' => fake()->unique()->company().' Supply Co.',
            'contact_name' => fake()->name(),
            'email' => fake()->unique()->companyEmail(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'tax_id' => 'TAX-'.fake()->numerify('##-#######'),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'is_active' => true,
            'notification_preferences' => ['email_enabled' => true],
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
