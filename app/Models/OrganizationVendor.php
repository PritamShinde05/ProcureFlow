<?php

namespace App\Models;

use App\Enums\KycStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class OrganizationVendor extends Pivot
{
    use Auditable, BelongsToOrganization, HasFactory;

    protected $table = 'organization_vendor';

    public $incrementing = true;

    protected $fillable = [
        'organization_id',
        'vendor_id',
        'kyc_status',
        'rejection_reason',
        'rating_notes',
        'invited_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'kyc_status' => KycStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function kycDocuments(): HasMany
    {
        return $this->hasMany(KycDocument::class, 'organization_vendor_id');
    }
}
