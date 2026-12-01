<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RfqResource;
use App\Models\Rfq;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RfqController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('rfqs:read'), 403);

        $rfqs = $actor->invitedRfqs()
            ->where('status', RfqStatus::OPEN->value)
            ->where('deadline_at', '>', now())
            ->with(['organization', 'purchaseRequisition.items', 'quotes' => fn ($q) => $q->where('vendor_id', $actor->id)])
            ->orderBy('deadline_at')
            ->paginate(25);

        return RfqResource::collection($rfqs);
    }

    public function show(Request $request, int $id): RfqResource
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('rfqs:read'), 403);

        $rfq = Rfq::withoutGlobalScopes()
            // Vendor is not tenant-scoped; authorization enforced via RfqPolicy::view
            ->with(['organization', 'purchaseRequisition.items', 'quotes' => fn ($q) => $q->where('vendor_id', $actor->id)])
            ->findOrFail($id);

        Gate::forUser($actor)->authorize('view', $rfq);
        $rfq->syncDeadlineStatusIfExpired();

        return new RfqResource($rfq);
    }
}
