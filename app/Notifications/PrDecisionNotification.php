<?php

namespace App\Notifications;

use App\Models\PurchaseRequisition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PrDecisionNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PurchaseRequisition $requisition) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statusLabel = $this->requisition->status->label();

        return [
            'title' => "PR {$this->requisition->number} {$statusLabel}",
            'body' => $this->requisition->rejection_reason
                ? "Reason: {$this->requisition->rejection_reason}"
                : "Your requisition '{$this->requisition->title}' is now {$statusLabel}.",
            'url' => route('requisitions.show', $this->requisition->id),
            'type' => 'pr_decision',
        ];
    }
}
