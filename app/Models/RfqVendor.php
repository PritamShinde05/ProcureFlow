<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class RfqVendor extends Pivot
{
    protected $table = 'rfq_vendor';

    public $incrementing = true;

    protected $fillable = [
        'rfq_id',
        'vendor_id',
        'invited_at',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
        ];
    }
}
