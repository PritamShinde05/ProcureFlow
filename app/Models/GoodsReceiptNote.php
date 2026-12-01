<?php

namespace App\Models;

use App\Enums\GrnType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class GoodsReceiptNote extends Model
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'purchase_order_id',
        'received_by',
        'parent_grn_id',
        'number',
        'type',
        'received_at',
        'notes',
        'is_posted',
    ];

    protected function casts(): array
    {
        return [
            'type' => GrnType::class,
            'received_at' => 'date',
            'is_posted' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $grn): void {
            if ($grn->getOriginal('is_posted')) {
                throw new LogicException('Posted GRNs are immutable; create an adjustment GRN instead.');
            }
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function parentGrn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_grn_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(self::class, 'parent_grn_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GrnItem::class, 'grn_id');
    }
}
