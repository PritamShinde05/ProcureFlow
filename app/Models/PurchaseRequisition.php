<?php

namespace App\Models;

use App\Enums\PrStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseRequisition extends Model
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'department_id',
        'requester_id',
        'approver_id',
        'number',
        'title',
        'justification',
        'status',
        'total',
        'fiscal_year',
        'fiscal_quarter',
        'submitted_at',
        'decided_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => PrStatus::class,
            'total' => 'decimal:2',
            'fiscal_year' => 'integer',
            'fiscal_quarter' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrItem::class);
    }

    public function rfq(): HasOne
    {
        return $this->hasOne(Rfq::class);
    }

    public function requiresFinanceController(): bool
    {
        return bccomp((string) $this->total, (string) $this->department->approval_threshold, 2) === 1;
    }
}
