<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user('vendor');

        $purchaseOrders = $vendor->purchaseOrders()
            ->with(['organization', 'items'])
            ->latest()
            ->paginate(25);

        return view('vendor.purchase-orders.index', compact('purchaseOrders'));
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder): View
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor->can('view', $purchaseOrder), 403);

        $purchaseOrder->load(['organization', 'items.grnItems', 'invoices']);

        return view('vendor.purchase-orders.show', compact('purchaseOrder'));
    }
}
