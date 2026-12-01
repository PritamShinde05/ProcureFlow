<?php

namespace App\Mail;

use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PurchaseOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly PurchaseOrder $purchaseOrder) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Purchase Order {$this->purchaseOrder->number} from {$this->purchaseOrder->organization->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.purchase-order',
        );
    }

    public function attachments(): array
    {
        if (! $this->purchaseOrder->pdf_path) {
            return [];
        }

        return [
            Attachment::fromStorageDisk('private', $this->purchaseOrder->pdf_path)
                ->as("{$this->purchaseOrder->number}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
