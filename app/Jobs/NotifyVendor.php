<?php

namespace App\Jobs;

use App\Mail\InvoiceOutcomeMail;
use App\Mail\RfqAwardedMail;
use App\Mail\RfqInvitationMail;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\Vendor;
use App\Models\VendorInvoice;
use App\Notifications\InvoiceOutcomeNotification;
use App\Notifications\RfqAwardedNotification;
use App\Notifications\RfqInvitedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyVendor implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Vendor $vendor,
        public readonly string $eventType,
        public readonly array $payload = [],
    ) {}

    public function handle(): void
    {
        $vendor = Vendor::find($this->vendor->id);
        if (! $vendor || ! $vendor->is_active) {
            return;
        }

        if ($this->eventType === 'rfq_invited' && isset($this->payload['rfq_id'])) {
            $rfq = Rfq::withoutGlobalScopes()->with('organization')->find($this->payload['rfq_id']);
            if ($rfq) {
                $vendor->notify(new RfqInvitedNotification($rfq));
                if ($vendor->wantsEmailNotification()) {
                    Mail::to($vendor->email)->send(new RfqInvitationMail($rfq, $vendor));
                }
            }
        } elseif ($this->eventType === 'rfq_awarded' && isset($this->payload['po_id'])) {
            $po = PurchaseOrder::withoutGlobalScopes()->with('organization')->find($this->payload['po_id']);
            if ($po) {
                $vendor->notify(new RfqAwardedNotification($po));
                if ($vendor->wantsEmailNotification()) {
                    Mail::to($vendor->email)->send(new RfqAwardedMail($po, $vendor));
                }
            }
        } elseif ($this->eventType === 'invoice_outcome' && isset($this->payload['invoice_id'])) {
            $invoice = VendorInvoice::withoutGlobalScopes()->with(['purchaseOrder', 'organization'])->find($this->payload['invoice_id']);
            if ($invoice) {
                $vendor->notify(new InvoiceOutcomeNotification($invoice));
                if ($vendor->wantsEmailNotification()) {
                    Mail::to($vendor->email)->send(new InvoiceOutcomeMail($invoice, $vendor));
                }
            }
        }
    }
}
