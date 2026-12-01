<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Organization;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorInvoice>
 */
class VendorInvoiceFactory extends Factory
{
    protected $model = VendorInvoice::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'purchase_order_id' => fn (array $attrs) => PurchaseOrder::factory()->create([
                'organization_id' => $attrs['organization_id'],
                'vendor_id' => $attrs['vendor_id'],
            ])->id,
            'vendor_id' => Vendor::factory(),
            'invoice_number' => 'INV-'.fake()->unique()->numerify('#####'),
            'total' => 1500.00,
            'status' => InvoiceStatus::SUBMITTED,
            'pdf_path' => null,
        ];
    }
}
