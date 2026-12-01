<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Http\Requests\ResolveInvoiceRequest;
use App\Models\VendorInvoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceResolutionController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', VendorInvoice::class);

        $invoices = VendorInvoice::with(['vendor', 'purchaseOrder', 'resolver'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $statuses = InvoiceStatus::cases();

        return view('invoices.index', compact('invoices', 'statuses'));
    }

    public function discrepancyQueue(Request $request): View
    {
        abort_unless($request->user()->hasRole(UserRole::FINANCE_CONTROLLER), 403);

        $heldInvoices = VendorInvoice::where('status', InvoiceStatus::DISCREPANCY_HOLD->value)
            ->with(['vendor', 'purchaseOrder'])
            ->oldest()
            ->paginate(25);

        return view('invoices.discrepancies', compact('heldInvoices'));
    }

    public function show(VendorInvoice $invoice): View
    {
        $this->authorize('view', $invoice);

        $invoice->load(['vendor', 'purchaseOrder.items.grnItems', 'items.poItem', 'resolver']);

        return view('invoices.show', compact('invoice'));
    }

    public function resolve(ResolveInvoiceRequest $request, VendorInvoice $invoice): RedirectResponse
    {
        $this->authorize('resolve', $invoice);

        $data = $request->validated();
        $this->invoiceService->resolveHold($invoice, $request->user(), $data['action'], $data['resolution_note']);

        return redirect()->route('invoices.discrepancies')->with('success', "Invoice {$invoice->invoice_number} updated.");
    }
}
