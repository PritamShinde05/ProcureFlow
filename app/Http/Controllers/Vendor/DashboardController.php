<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user('vendor');

        $openRfqs = $vendor->invitedRfqs()
            ->where('status', RfqStatus::OPEN->value)
            ->where('deadline_at', '>', now())
            ->with('organization')
            ->orderBy('deadline_at')
            ->get();

        $submittedQuotesCount = $vendor->quotes()->count();
        $awardedPos = $vendor->purchaseOrders()->with('organization')->latest()->limit(8)->get();
        $invoicesByStatus = $vendor->invoices()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $organizations = $vendor->organizationVendors()->with('organization')->get();

        return view('vendor.dashboard', compact(
            'vendor',
            'openRfqs',
            'submittedQuotesCount',
            'awardedPos',
            'invoicesByStatus',
            'organizations'
        ));
    }
}
