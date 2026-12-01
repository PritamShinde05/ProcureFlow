<?php

namespace App\Notifications;

use App\Models\PurchaseOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RfqAwardedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly PurchaseOrder $purchaseOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => "Purchase Order Awarded: {$this->purchaseOrder->number}",
            'body' => "{$this->purchaseOrder->organization->name} awarded PO {$this->purchaseOrder->number} ($".number_format((float) $this->purchaseOrder->total, 2).").",
            'url' => route('vendor.purchase-orders.show', $this->purchaseOrder->id),
            'type' => 'rfq_awarded',
        ];
    }
}
