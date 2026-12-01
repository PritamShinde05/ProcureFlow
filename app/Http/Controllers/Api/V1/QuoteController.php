<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuoteRequest;
use App\Http\Resources\Api\V1\RfqQuoteResource;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Models\Vendor;
use App\Services\RfqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class QuoteController extends Controller
{
    public function __construct(private readonly RfqService $rfqService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('rfqs:read'), 403);

        $quotes = RfqQuote::visibleTo($actor)
            ->with(['rfq.organization', 'items.prItem'])
            ->latest('submitted_at')
            ->paginate(25);

        return RfqQuoteResource::collection($quotes);
    }

    public function upsert(SubmitQuoteRequest $request, int $id): RfqQuoteResource|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof Vendor && $actor->tokenCan('quotes:write'), 403);

        $rfq = Rfq::withoutGlobalScopes()->findOrFail($id);

        if (! $rfq->vendors()->where('vendors.id', $actor->id)->exists()) {
            return response()->json(['message' => 'You are not invited to this RFQ.'], 403);
        }

        // FR-13 & PRD Page 23/25: 422 after the deadline
        if ($rfq->status !== RfqStatus::OPEN || $rfq->isPastDeadline()) {
            return response()->json([
                'message' => 'Quote submission rejected: the RFQ deadline has passed.',
                'errors' => ['deadline' => ['The RFQ deadline has passed.']],
            ], 422);
        }

        Gate::forUser($actor)->authorize('submit', [RfqQuote::class, $rfq]);

        $quote = $this->rfqService->submitQuote($rfq, $actor, $request->validated());

        return new RfqQuoteResource($quote);
    }
}
