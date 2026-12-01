<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitQuoteRequest;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Services\RfqService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RfqController extends Controller
{
    public function __construct(private readonly RfqService $rfqService) {}

    public function index(Request $request): View
    {
        $vendor = $request->user('vendor');

        $rfqs = $vendor->invitedRfqs()
            ->where('status', '!=', RfqStatus::DRAFT->value)
            ->with(['organization', 'quotes' => fn ($q) => $q->where('vendor_id', $vendor->id)])
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('vendor.rfqs.index', compact('rfqs'));
    }

    public function show(Request $request, Rfq $rfq): View
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor->can('view', $rfq), 403);

        $rfq->syncDeadlineStatusIfExpired();
        $rfq->load(['organization', 'purchaseRequisition.items']);

        // Never expose competitor quotes — query only this vendor's own quote
        $myQuote = RfqQuote::visibleTo($vendor)
            ->where('rfq_id', $rfq->id)
            ->with('items')
            ->first();

        return view('vendor.rfqs.show', compact('rfq', 'myQuote'));
    }

    public function submitQuote(SubmitQuoteRequest $request, Rfq $rfq): RedirectResponse
    {
        $vendor = $request->user('vendor');

        // Explicit check for deadline to return clear error; policy also denies
        if ($rfq->status !== RfqStatus::OPEN || $rfq->isPastDeadline()) {
            return back()->withErrors(['deadline' => 'Cannot submit or update quote after the RFQ deadline.']);
        }

        abort_unless($vendor->can('submit', [RfqQuote::class, $rfq]), 403);

        $this->rfqService->submitQuote($rfq, $vendor, $request->validated());

        return back()->with('success', 'Your sealed quote has been recorded. You may update it until the deadline.');
    }

    public function myQuotes(Request $request): View
    {
        $vendor = $request->user('vendor');

        $quotes = RfqQuote::visibleTo($vendor)
            ->with(['rfq.organization', 'items.prItem'])
            ->latest('submitted_at')
            ->paginate(25);

        return view('vendor.quotes.index', compact('quotes'));
    }
}
