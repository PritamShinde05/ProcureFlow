<?php

namespace App\Models;

use App\Enums\RfqStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rfq extends Model
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'purchase_requisition_id',
        'created_by',
        'number',
        'title',
        'specifications',
        'delivery_terms',
        'deadline_at',
        'deadline_extended_count',
        'status',
        'award_justification',
        'awarded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'deadline_at' => 'datetime',
            'deadline_extended_count' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'rfq_vendor')
            ->using(RfqVendor::class)
            ->withPivot(['invited_at'])
            ->withTimestamps();
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(RfqQuote::class);
    }

    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }

    public function isSealed(): bool
    {
        if ($this->status === RfqStatus::DRAFT || $this->status === RfqStatus::OPEN) {
            return true;
        }

        return $this->deadline_at !== null && $this->deadline_at->isFuture();
    }

    public function isPastDeadline(): bool
    {
        return $this->deadline_at !== null && $this->deadline_at->lessThanOrEqualTo(now());
    }

    public function canRevealQuotes(): bool
    {
        return $this->status !== RfqStatus::DRAFT
            && $this->status !== RfqStatus::CANCELLED
            && $this->isPastDeadline()
            && in_array($this->status, [RfqStatus::CLOSED, RfqStatus::AWARDED], true);
    }

    public function syncDeadlineStatusIfExpired(): void
    {
        if ($this->status === RfqStatus::OPEN && $this->isPastDeadline()) {
            $this->update(['status' => RfqStatus::CLOSED]);
        }
    }

    public function scopeInvitedVendor(Builder $query, Vendor $vendor): Builder
    {
        return $query->whereHas('vendors', fn (Builder $q) => $q->where('vendors.id', $vendor->id));
    }
}
