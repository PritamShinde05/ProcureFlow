<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorInvoice extends Model
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'purchase_order_id',
        'vendor_id',
        'invoice_number',
        'total',
        'status',
        'pdf_path',
        'discrepancy_reason',
        'match_details',
        'resolved_by',
        'resolution_note',
        'resolved_at',
        'resubmission_of_id',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'match_details' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function previousSubmission(): BelongsTo
    {
        return $this->belongsTo(self::class, 'resubmission_of_id');
    }
}
