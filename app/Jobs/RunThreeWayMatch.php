<?php

namespace App\Jobs;

use App\Models\VendorInvoice;
use App\Services\ThreeWayMatchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunThreeWayMatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 15, 30];

    public function __construct(public readonly VendorInvoice $invoice) {}

    public function handle(ThreeWayMatchService $service): void
    {
        $service->match($this->invoice);
    }
}
