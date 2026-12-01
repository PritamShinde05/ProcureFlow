<?php

namespace App\Models;

use App\Enums\EmailStatus;
use App\Enums\PoStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'rfq_id',
        'rfq_quote_id',
        'vendor_id',
        'created_by',
        'number',
        'total',
        'status',
        'expected_delivery_date',
        'delivery_terms',
        'pdf_path',
        'email_status',
        'email_error',
        'emailed_at',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'status' => PoStatus::class,
            'expected_delivery_date' => 'date',
            'email_status' => EmailStatus::class,
            'emailed_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(RfqQuote::class, 'rfq_quote_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoItem::class);
    }

    public function goodsReceiptNotes(): HasMany
    {
        return $this->hasMany(GoodsReceiptNote::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(VendorInvoice::class);
    }

    public static function createFromQuote(RfqQuote $quote, User $officer): self
    {
        $rfq = $quote->rfq()->with('purchaseRequisition')->firstOrFail();
        $quote->loadMissing('items.prItem');

        $year = now()->format('Y');
        $sequence = (int) static::withoutGlobalScopes()
            // Admin/award number generation across org
            ->where('organization_id', $rfq->organization_id)
            ->count() + 1;

        $poNumber = sprintf('PO-%s-%04d', $year, $sequence);

        $po = static::create([
            'organization_id' => $rfq->organization_id,
            'rfq_id' => $rfq->id,
            'rfq_quote_id' => $quote->id,
            'vendor_id' => $quote->vendor_id,
            'created_by' => $officer->id,
            'number' => $poNumber,
            'total' => $quote->total,
            'status' => PoStatus::ISSUED,
            'expected_delivery_date' => now()->addDays($quote->delivery_days)->toDateString(),
            'delivery_terms' => $rfq->delivery_terms,
            'email_status' => EmailStatus::PENDING,
        ]);

        foreach ($quote->items as $quoteItem) {
            $po->items()->create([
                'pr_item_id' => $quoteItem->pr_item_id,
                'description' => $quoteItem->prItem->description,
                'quantity' => $quoteItem->quantity,
                'unit_price' => $quoteItem->unit_price,
                'line_total' => $quoteItem->line_total,
            ]);
        }

        return $po;
    }
}
