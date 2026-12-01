<?php

namespace App\Mail;

use App\Models\Organization;
use App\Models\Vendor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VendorInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Organization $organization,
        public readonly Vendor $vendor,
        public readonly ?string $temporaryPassword = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->organization->name} invited you to ProcureFlow Vendor Portal",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vendor-invitation',
        );
    }
}
