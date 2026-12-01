<?php

namespace App\Models;

use App\Enums\KycDocumentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycDocument extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'organization_vendor_id',
        'type',
        'original_filename',
        'file_path',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => KycDocumentStatus::class,
        ];
    }

    public function organizationVendor(): BelongsTo
    {
        return $this->belongsTo(OrganizationVendor::class, 'organization_vendor_id');
    }
}
