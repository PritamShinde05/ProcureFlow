<?php

namespace App\Mail;

use App\Models\Rfq;
use App\Models\Vendor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RfqInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Rfq $rfq,
        public readonly Vendor $vendor,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Invitation to Quote: {$this->rfq->number} — {$this->rfq->organization->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rfq-invitation',
        );
    }
}
