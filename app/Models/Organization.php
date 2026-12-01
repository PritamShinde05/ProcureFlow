<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'timezone',
        'fiscal_quarter_start_month',
        'matching_tolerance',
        'contact_email',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_quarter_start_month' => 'integer',
            'matching_tolerance' => 'decimal:2',
        ];
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'organization_vendor')
            ->using(OrganizationVendor::class)
            ->withPivot(['id', 'kyc_status', 'rejection_reason', 'rating_notes', 'invited_by', 'verified_by', 'verified_at'])
            ->withTimestamps();
    }

    public function organizationVendors(): HasMany
    {
        return $this->hasMany(OrganizationVendor::class);
    }

    public function purchaseRequisitions(): HasMany
    {
        return $this->hasMany(PurchaseRequisition::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(Rfq::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * Compute current fiscal year and quarter (1..4) in the organization's timezone.
     *
     * @return array{year: int, quarter: int, start_utc: CarbonImmutable, end_utc: CarbonImmutable}
     */
    public function currentFiscalQuarter(?CarbonImmutable $now = null): array
    {
        $tz = $this->timezone ?: 'UTC';
        $localNow = ($now ?? CarbonImmutable::now('UTC'))->setTimezone($tz);
        $startMonth = max(1, min(12, (int) $this->fiscal_quarter_start_month));

        $monthsSinceFiscalStart = ($localNow->month - $startMonth + 12) % 12;
        $quarter = intdiv($monthsSinceFiscalStart, 3) + 1;

        $fiscalYearStartYear = $localNow->month >= $startMonth ? $localNow->year : $localNow->year - 1;
        $quarterStartMonthOffset = ($quarter - 1) * 3;
        $quarterStart = CarbonImmutable::create($fiscalYearStartYear, $startMonth, 1, 0, 0, 0, $tz)
            ->addMonths($quarterStartMonthOffset);
        $quarterEnd = $quarterStart->addMonths(3)->subSecond();

        return [
            'year' => $fiscalYearStartYear,
            'quarter' => $quarter,
            'start_utc' => $quarterStart->setTimezone('UTC'),
            'end_utc' => $quarterEnd->setTimezone('UTC'),
        ];
    }
}
