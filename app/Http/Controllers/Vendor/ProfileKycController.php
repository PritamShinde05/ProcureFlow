<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\OrganizationVendor;
use App\Services\VendorKycService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileKycController extends Controller
{
    public function __construct(private readonly VendorKycService $kycService) {}

    public function edit(Request $request): View
    {
        $vendor = $request->user('vendor');
        $organizationLinks = $vendor->organizationVendors()
            ->with(['organization', 'kycDocuments'])
            ->get();

        return view('vendor.profile', compact('vendor', 'organizationLinks'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $vendor = $request->user('vendor');

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'email_enabled' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'company_name' => $data['company_name'],
            'contact_name' => $data['contact_name'],
            'tax_id' => $data['tax_id'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'notification_preferences' => [
                'email_enabled' => $request->boolean('email_enabled'),
            ],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $vendor->update($payload);

        return back()->with('success', 'Vendor profile updated.');
    }

    public function uploadKyc(Request $request, OrganizationVendor $organizationVendor): RedirectResponse
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor->can('uploadKyc', $organizationVendor), 403);

        $data = $request->validate([
            'type' => ['required', 'string', 'max:64'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $this->kycService->uploadDocument(
            $organizationVendor,
            $vendor,
            $data['type'],
            $request->file('document')
        );

        return back()->with('success', 'KYC document uploaded for review.');
    }
}
