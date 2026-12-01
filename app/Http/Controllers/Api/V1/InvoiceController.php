<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function store(StoreInvoiceRequest $request, int $id): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('invoices:write'), 403);

        $po = PurchaseOrder::withoutGlobalScopes()->findOrFail($id);
        Gate::forUser($actor)->authorize('create', [VendorInvoice::class, $po]);

        $invoice = $this->invoiceService->submit(
            $po,
            $actor,
            $request->validated(),
            $request->file('invoice_pdf')
        );

        return (new InvoiceResource($invoice))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $id): InvoiceResource
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('invoices:write'), 403);

        $invoice = VendorInvoice::withoutGlobalScopes()
            ->with('items')
            ->findOrFail($id);

        Gate::forUser($actor)->authorize('view', $invoice);

        return new InvoiceResource($invoice);
    }
}
