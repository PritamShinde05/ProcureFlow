<?php

namespace App\Jobs;

use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Notifications\PrPendingApprovalNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyApprover implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly PurchaseRequisition $requisition,
        public readonly User $approver,
    ) {}

    public function handle(): void
    {
        $pr = PurchaseRequisition::withoutGlobalScopes()
            ->with(['department', 'requester'])
            ->find($this->requisition->id);

        $approver = User::withoutGlobalScopes()->find($this->approver->id);

        if ($pr && $approver && $approver->is_active) {
            $approver->notify(new PrPendingApprovalNotification($pr));
        }
    }
}
