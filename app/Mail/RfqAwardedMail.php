<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use App\Models\Vendor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RfqAwardedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PurchaseOrder $purchaseOrder,
        public readonly Vendor $vendor,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Bid Awarded: {$this->purchaseOrder->number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rfq-awarded',
        );
    }
}
