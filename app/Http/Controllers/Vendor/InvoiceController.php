<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\PurchaseOrder;
use App\Models\VendorInvoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request): View
    {
        $vendor = $request->user('vendor');

        $invoices = $vendor->invoices()
            ->with(['organization', 'purchaseOrder'])
            ->latest()
            ->paginate(25);

        return view('vendor.invoices.index', compact('invoices'));
    }

    public function create(Request $request): View
    {
        $vendor = $request->user('vendor');
        $purchaseOrders = $vendor->purchaseOrders()
            ->with(['organization', 'items.grnItems'])
            ->latest()
            ->get();

        $selectedPo = $request->filled('po_id')
            ? $purchaseOrders->firstWhere('id', $request->integer('po_id'))
            : $purchaseOrders->first();

        $resubmitInvoice = $request->filled('resubmit_id')
            ? $vendor->invoices()->with('items')->find($request->integer('resubmit_id'))
            : null;

        return view('vendor.invoices.create', compact('purchaseOrders', 'selectedPo', 'resubmitInvoice'));
    }

    public function store(StoreInvoiceRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor->can('create', [VendorInvoice::class, $purchaseOrder]), 403);

        $invoice = $this->invoiceService->submit(
            $purchaseOrder,
            $vendor,
            $request->validated(),
            $request->file('invoice_pdf')
        );

        return redirect()->route('vendor.invoices.index')->with(
            'success',
            "Invoice {$invoice->invoice_number} submitted and queued for three-way matching."
        );
    }
}
