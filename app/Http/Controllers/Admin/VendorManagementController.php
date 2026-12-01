<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideKycRequest;
use App\Http\Requests\InviteVendorRequest;
use App\Models\OrganizationVendor;
use App\Services\VendorKycService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorManagementController extends Controller
{
    public function __construct(private readonly VendorKycService $kycService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationVendor::class);

        $vendors = OrganizationVendor::with(['vendor', 'kycDocuments', 'verifier'])
            ->when($request->filled('kyc_status'), fn ($q) => $q->where('kyc_status', $request->string('kyc_status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->whereHas('vendor', fn ($vq) => $vq->where('company_name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $statuses = KycStatus::cases();

        return view('admin.vendors.index', compact('vendors', 'statuses'));
    }

    public function createInvite(): View
    {
        $this->authorize('invite', OrganizationVendor::class);

        return view('admin.vendors.invite');
    }

    public function storeInvite(InviteVendorRequest $request): RedirectResponse
    {
        $this->authorize('invite', OrganizationVendor::class);

        $orgVendor = $this->kycService->inviteVendor(
            $request->user()->organization,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('admin.vendors.show', $orgVendor)
            ->with('success', "Vendor '{$orgVendor->vendor->company_name}' invited to organization.");
    }

    public function show(OrganizationVendor $organizationVendor): View
    {
        $this->authorize('view', $organizationVendor);

        $organizationVendor->load(['vendor', 'kycDocuments', 'verifier', 'inviter']);

        return view('admin.vendors.show', compact('organizationVendor'));
    }

    public function decideKyc(DecideKycRequest $request, OrganizationVendor $organizationVendor): RedirectResponse
    {
        $this->authorize('decideKyc', $organizationVendor);

        $data = $request->validated();

        if ($data['decision'] === 'approve') {
            $this->kycService->approveKyc($organizationVendor, $request->user(), $data['rating_notes'] ?? null);

            return back()->with('success', 'Vendor KYC verified. Vendor can now be invited to RFQs.');
        }

        $this->kycService->rejectKyc($organizationVendor, $request->user(), $data['rejection_reason']);

        return back()->with('success', 'Vendor KYC rejected with reason.');
    }
}
