<?php

namespace App\Notifications;

use App\Models\PurchaseRequisition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PrPendingApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PurchaseRequisition $requisition) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (method_exists($notifiable, 'wantsEmailNotification') && $notifiable->wantsEmailNotification()) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Approval Required: {$this->requisition->number}")
            ->line("Purchase Requisition {$this->requisition->number} ({$this->requisition->title}) requires your review.")
            ->line('Total: $'.number_format((float) $this->requisition->total, 2))
            ->action('Review Requisition', route('approvals.show', $this->requisition->id));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "PR {$this->requisition->number} awaiting approval",
            'body' => "{$this->requisition->title} ($".number_format((float) $this->requisition->total, 2).")",
            'url' => route('approvals.show', $this->requisition->id),
            'type' => 'pr_pending_approval',
        ];
    }
}
