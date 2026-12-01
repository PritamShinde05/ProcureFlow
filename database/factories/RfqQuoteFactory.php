<?php

namespace Database\Factories;

use App\Enums\QuoteStatus;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RfqQuote>
 */
class RfqQuoteFactory extends Factory
{
    protected $model = RfqQuote::class;

    public function definition(): array
    {
        return [
            'rfq_id' => Rfq::factory(),
            'vendor_id' => Vendor::factory(),
            'total' => 1500.00,
            'delivery_days' => 7,
            'validity_days' => 30,
            'notes' => 'Standard commercial warranty included.',
            'status' => QuoteStatus::SUBMITTED,
            'submitted_at' => now(),
        ];
    }
}
