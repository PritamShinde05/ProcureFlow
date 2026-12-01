<?php

namespace App\Http\Controllers;

use App\Enums\KycStatus;
use App\Models\OrganizationVendor;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrganizationVendor::class);

        $verifiedVendors = OrganizationVendor::where('kyc_status', KycStatus::VERIFIED->value)
            ->with('vendor')
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->whereHas('vendor', fn ($vq) => $vq->where('company_name', 'like', $term));
            })
            ->paginate(25)
            ->withQueryString();

        $poCounts = PurchaseOrder::selectRaw('vendor_id, COUNT(*) as po_count, SUM(total) as po_total')
            ->groupBy('vendor_id')
            ->get()
            ->keyBy('vendor_id');

        return view('procurement.vendors', compact('verifiedVendors', 'poCounts'));
    }
}
