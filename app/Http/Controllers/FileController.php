<?php

namespace App\Http\Controllers;

use App\Models\KycDocument;
use App\Models\PurchaseOrder;
use App\Models\VendorInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function kycDocument(Request $request, KycDocument $document): StreamedResponse
    {
        $actor = Auth::guard('web')->user() ?? Auth::guard('vendor')->user();
        abort_unless($actor !== null, 403);

        $orgVendor = $document->organizationVendor;
        abort_unless($orgVendor !== null, 404);

        if (! $actor->can('view', $orgVendor) && ! ($actor instanceof \App\Models\Vendor && $orgVendor->vendor_id === $actor->id)) {
            abort(403);
        }

        abort_unless(Storage::disk('private')->exists($document->file_path), 404);

        return Storage::disk('private')->download($document->file_path, $document->original_filename);
    }

    public function purchaseOrderPdf(Request $request, PurchaseOrder $purchaseOrder): StreamedResponse
    {
        $actor = Auth::guard('web')->user() ?? Auth::guard('vendor')->user();
        abort_unless($actor !== null && $actor->can('view', $purchaseOrder), 403);

        if (! $purchaseOrder->pdf_path || ! Storage::disk('private')->exists($purchaseOrder->pdf_path)) {
            $po = $purchaseOrder->load(['organization', 'vendor', 'items', 'rfq.purchaseRequisition.department', 'creator']);
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.purchase-order', ['po' => $po]);
            $path = "purchase-orders/{$po->organization_id}/{$po->number}.pdf";
            Storage::disk('private')->put($path, $pdf->output());
            $purchaseOrder->update(['pdf_path' => $path]);
        }

        return Storage::disk('private')->download($purchaseOrder->pdf_path, "{$purchaseOrder->number}.pdf");
    }

    public function invoicePdf(Request $request, VendorInvoice $invoice): StreamedResponse
    {
        $actor = Auth::guard('web')->user() ?? Auth::guard('vendor')->user();
        abort_unless($actor !== null && $actor->can('view', $invoice), 403);

        abort_unless($invoice->pdf_path && Storage::disk('private')->exists($invoice->pdf_path), 404);

        return Storage::disk('private')->download($invoice->pdf_path, "invoice-{$invoice->invoice_number}.pdf");
    }
}
