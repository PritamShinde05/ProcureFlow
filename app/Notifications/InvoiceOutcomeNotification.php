<?php

namespace App\Notifications;

use App\Models\VendorInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InvoiceOutcomeNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly VendorInvoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Invoice {$this->invoice->invoice_number}: {$this->invoice->status->label()}",
            'body' => $this->invoice->discrepancy_reason ?? $this->invoice->resolution_note ?? 'Three-way matching completed.',
            'url' => route('vendor.invoices.index'),
            'type' => 'invoice_outcome',
        ];
    }
}
