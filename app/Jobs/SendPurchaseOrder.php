<?php

namespace App\Jobs;

use App\Enums\EmailStatus;
use App\Mail\PurchaseOrderMail;
use App\Models\PurchaseOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SendPurchaseOrder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(public readonly PurchaseOrder $purchaseOrder) {}

    public function handle(): void
    {
        $po = PurchaseOrder::withoutGlobalScopes()
            // Queue worker runs without a tenant web session
            ->with(['organization', 'vendor', 'items', 'rfq.purchaseRequisition.department', 'creator'])
            ->findOrFail($this->purchaseOrder->id);

        $pdf = Pdf::loadView('pdf.purchase-order', ['po' => $po]);
        $pdfPath = "purchase-orders/{$po->organization_id}/{$po->number}.pdf";

        Storage::disk('private')->put($pdfPath, $pdf->output());

        $po->update(['pdf_path' => $pdfPath]);

        Mail::to($po->vendor->email)->send(new PurchaseOrderMail($po));

        $po->update([
            'email_status' => EmailStatus::SENT,
            'email_error' => null,
            'emailed_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $po = PurchaseOrder::withoutGlobalScopes()->find($this->purchaseOrder->id);
        if ($po) {
            $po->update([
                'email_status' => EmailStatus::FAILED,
                'email_error' => mb_substr($exception->getMessage(), 0, 500),
            ]);
        }
    }
}
