<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RfqQuote extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'rfq_id',
        'vendor_id',
        'total',
        'delivery_days',
        'validity_days',
        'notes',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'delivery_days' => 'integer',
            'validity_days' => 'integer',
            'status' => QuoteStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqQuoteItem::class);
    }

    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }

    /**
     * FR-12 Second-layer query-level sealed-bid protection.
     * Ensures unauthorized quote rows and prices are never even loaded into memory.
     */
    public function scopeVisibleTo(Builder $query, User|Vendor $actor): Builder
    {
        if ($actor instanceof Vendor) {
            return $query->where($this->qualifyColumn('vendor_id'), $actor->id);
        }

        if (! $actor->hasRole(UserRole::PROCUREMENT_OFFICER, UserRole::FINANCE_CONTROLLER)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('rfq', function (Builder $rfqQuery) use ($actor): void {
            $rfqQuery->where('organization_id', $actor->organization_id)
                ->whereIn('status', [RfqStatus::CLOSED->value, RfqStatus::AWARDED->value])
                ->where('deadline_at', '<=', now());
        });
    }
}
