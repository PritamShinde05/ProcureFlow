<?php

namespace App\Services;

use App\Enums\KycDocumentStatus;
use App\Enums\KycStatus;
use App\Mail\VendorInvitationMail;
use App\Models\KycDocument;
use App\Models\Organization;
use App\Models\OrganizationVendor;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VendorKycService
{
    public function inviteVendor(Organization $org, User $inviter, array $data): OrganizationVendor
    {
        return DB::transaction(function () use ($org, $inviter, $data): OrganizationVendor {
            $vendor = Vendor::where('email', $data['email'])->first();
            $temporaryPassword = null;

            if (! $vendor) {
                $temporaryPassword = Str::random(14);
                $vendor = Vendor::create([
                    'company_name' => $data['company_name'],
                    'contact_name' => $data['contact_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($temporaryPassword),
                    'tax_id' => $data['tax_id'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'is_active' => true,
                ]);
            }

            $orgVendor = OrganizationVendor::withoutGlobalScopes()->firstOrCreate(
                [
                    'organization_id' => $org->id,
                    'vendor_id' => $vendor->id,
                ],
                [
                    'kyc_status' => KycStatus::PENDING,
                    'invited_by' => $inviter->id,
                ]
            );

            AuditService::record($inviter, 'vendor.invited', $orgVendor, null, [
                'vendor_id' => $vendor->id,
                'email' => $vendor->email,
            ], $org->id);

            Mail::to($vendor->email)->queue(new VendorInvitationMail($org, $vendor, $temporaryPassword));

            return $orgVendor->load('vendor');
        });
    }

    public function uploadDocument(OrganizationVendor $orgVendor, Vendor $vendor, string $type, UploadedFile $file): KycDocument
    {
        $path = $file->store('kyc/'.$orgVendor->id, 'private');

        $doc = KycDocument::create([
            'organization_vendor_id' => $orgVendor->id,
            'type' => $type,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => KycDocumentStatus::PENDING,
        ]);

        if ($orgVendor->kyc_status === KycStatus::REJECTED) {
            $orgVendor->update([
                'kyc_status' => KycStatus::PENDING,
                'rejection_reason' => null,
            ]);
        }

        AuditService::record($vendor, 'kyc_document.uploaded', $doc, null, [
            'type' => $type,
            'original_filename' => $doc->original_filename,
        ], $orgVendor->organization_id);

        return $doc;
    }

    public function approveKyc(OrganizationVendor $orgVendor, User $admin, ?string $notes = null): OrganizationVendor
    {
        return DB::transaction(function () use ($orgVendor, $admin, $notes): OrganizationVendor {
            $oldStatus = $orgVendor->kyc_status->value;

            $orgVendor->update([
                'kyc_status' => KycStatus::VERIFIED,
                'rejection_reason' => null,
                'rating_notes' => $notes ?? $orgVendor->rating_notes,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $orgVendor->kycDocuments()->update(['status' => KycDocumentStatus::APPROVED]);

            AuditService::record($admin, 'vendor_kyc.approved', $orgVendor, ['kyc_status' => $oldStatus], [
                'kyc_status' => KycStatus::VERIFIED->value,
                'verified_at' => $orgVendor->verified_at?->toIso8601String(),
            ], $orgVendor->organization_id);

            return $orgVendor->fresh(['vendor', 'kycDocuments']);
        });
    }

    public function rejectKyc(OrganizationVendor $orgVendor, User $admin, string $reason): OrganizationVendor
    {
        return DB::transaction(function () use ($orgVendor, $admin, $reason): OrganizationVendor {
            $oldStatus = $orgVendor->kyc_status->value;

            $orgVendor->update([
                'kyc_status' => KycStatus::REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => null,
            ]);

            $orgVendor->kycDocuments()->update(['status' => KycDocumentStatus::REJECTED]);

            AuditService::record($admin, 'vendor_kyc.rejected', $orgVendor, ['kyc_status' => $oldStatus], [
                'kyc_status' => KycStatus::REJECTED->value,
                'rejection_reason' => $reason,
            ], $orgVendor->organization_id);

            return $orgVendor->fresh(['vendor', 'kycDocuments']);
        });
    }
}
