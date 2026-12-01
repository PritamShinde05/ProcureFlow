<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\Auditable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use SensitiveParameter;

class Vendor extends Authenticatable
{
    use Auditable, HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_name',
        'contact_name',
        'email',
        'password',
        'tax_id',
        'phone',
        'address',
        'is_active',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notification_preferences' => 'array',
        ];
    }

    public function getRoleAttribute(): UserRole
    {
        return UserRole::VENDOR;
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_vendor')
            ->using(OrganizationVendor::class)
            ->withPivot(['id', 'kyc_status', 'rejection_reason', 'rating_notes', 'invited_by', 'verified_by', 'verified_at'])
            ->withTimestamps();
    }

    public function organizationVendors(): HasMany
    {
        return $this->hasMany(OrganizationVendor::class);
    }

    public function invitedRfqs(): BelongsToMany
    {
        return $this->belongsToMany(Rfq::class, 'rfq_vendor')
            ->withPivot(['invited_at'])
            ->withTimestamps();
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(RfqQuote::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(VendorInvoice::class);
    }

    public function wantsEmailNotification(string $key = 'email_enabled'): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) ($prefs[$key] ?? true);
    }

    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $notification = new ResetPassword($token);
        $notification->createUrlUsing(fn (Vendor $vendor, string $t) => url(route('password.reset', [
            'token' => $t,
            'email' => $vendor->getEmailForPasswordReset(),
            'broker' => 'vendors',
        ], false)));

        $this->notify($notification);
    }
}
