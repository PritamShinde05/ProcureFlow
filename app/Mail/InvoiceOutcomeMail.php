<?php

namespace App\Mail;

use App\Models\Vendor;
use App\Models\VendorInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceOutcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly VendorInvoice $invoice,
        public readonly Vendor $vendor,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Invoice {$this->invoice->invoice_number} Status: {$this->invoice->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-outcome',
        );
    }
}
