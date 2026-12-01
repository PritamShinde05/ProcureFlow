<?php

namespace App\Notifications;

use App\Models\Rfq;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RfqInvitedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Rfq $rfq) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "New RFQ Invitation: {$this->rfq->number}",
            'body' => "{$this->rfq->organization->name} invited you to bid on '{$this->rfq->title}'.",
            'url' => route('vendor.rfqs.show', $this->rfq->id),
            'type' => 'rfq_invited',
        ];
    }
}
