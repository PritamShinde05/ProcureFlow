<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'pr_item_id',
        'description',
        'quantity',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function prItem(): BelongsTo
    {
        return $this->belongsTo(PrItem::class);
    }

    public function grnItems(): HasMany
    {
        return $this->hasMany(GrnItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function acceptedQuantity(): int
    {
        return (int) $this->grnItems()->sum('qty_intact');
    }

    public function damagedQuantity(): int
    {
        return (int) $this->grnItems()->sum('qty_damaged');
    }

    public function openQuantity(): int
    {
        $totalReceived = $this->acceptedQuantity() + $this->damagedQuantity();

        return max(0, $this->quantity - $totalReceived);
    }

    public function billedQuantity(?int $excludeInvoiceId = null): int
    {
        return (int) $this->invoiceItems()
            ->whereHas('invoice', function ($q) use ($excludeInvoiceId): void {
                $q->whereIn('status', [
                    InvoiceStatus::SUBMITTED->value,
                    InvoiceStatus::APPROVED_FOR_PAYMENT->value,
                    InvoiceStatus::DISCREPANCY_HOLD->value,
                ]);
                if ($excludeInvoiceId !== null) {
                    $q->where('vendor_invoices.id', '!=', $excludeInvoiceId);
                }
            })
            ->sum('quantity');
    }
}
