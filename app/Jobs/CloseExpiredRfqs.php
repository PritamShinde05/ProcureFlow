<?php

namespace App\Jobs;

use App\Enums\RfqStatus;
use App\Models\Rfq;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CloseExpiredRfqs implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Rfq::withoutGlobalScopes()
            // Scheduled system job operates across all organizations
            ->where('status', RfqStatus::OPEN->value)
            ->where('deadline_at', '<=', now())
            ->chunkById(100, function ($rfqs): void {
                foreach ($rfqs as $rfq) {
                    $rfq->update(['status' => RfqStatus::CLOSED]);
                    AuditService::record(null, 'rfq.closed_by_deadline', $rfq, ['status' => RfqStatus::OPEN->value], [
                        'status' => RfqStatus::CLOSED->value,
                    ], $rfq->organization_id);
                }
            });
    }
}
