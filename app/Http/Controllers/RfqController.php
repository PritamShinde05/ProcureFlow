<?php

namespace App\Http\Controllers;

use App\Enums\KycStatus;
use App\Enums\PrStatus;
use App\Enums\RfqStatus;
use App\Http\Requests\AwardRfqRequest;
use App\Http\Requests\ExtendRfqDeadlineRequest;
use App\Http\Requests\StoreRfqRequest;
use App\Models\OrganizationVendor;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\RfqQuote;
use App\Services\AwardService;
use App\Services\RfqService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RfqController extends Controller
{
    public function __construct(
        private readonly RfqService $rfqService,
        private readonly AwardService $awardService,
    ) {}

    public function approvedPrs(): View
    {
        $this->authorize('create', Rfq::class);

        $approvedPrs = PurchaseRequisition::where('status', PrStatus::APPROVED->value)
            ->with(['department', 'requester', 'items'])
            ->oldest('decided_at')
            ->paginate(25);

        return view('rfqs.approved-prs', compact('approvedPrs'));
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Rfq::class);

        // Sync any newly expired RFQs lazily on list view
        Rfq::where('status', RfqStatus::OPEN->value)
            ->where('deadline_at', '<=', now())
            ->each(fn (Rfq $rfq) => $rfq->syncDeadlineStatusIfExpired());

        $rfqs = Rfq::with(['purchaseRequisition.department', 'creator'])
            ->withCount(['vendors', 'quotes'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('number', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $statuses = RfqStatus::cases();

        return view('rfqs.index', compact('rfqs', 'statuses'));
    }

    public function create(PurchaseRequisition $requisition): View
    {
        $this->authorize('create', Rfq::class);
        abort_unless($requisition->status === PrStatus::APPROVED && ! $requisition->rfq()->exists(), 404);

        $requisition->load(['items', 'department']);

        $verifiedVendors = OrganizationVendor::where('kyc_status', KycStatus::VERIFIED->value)
            ->with('vendor')
            ->get()
            ->pluck('vendor')
            ->sortBy('company_name')
            ->values();

        return view('rfqs.create', compact('requisition', 'verifiedVendors'));
    }

    public function store(StoreRfqRequest $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('create', Rfq::class);

        $rfq = $this->rfqService->createFromPr($requisition, $request->user(), $request->validated());

        return redirect()->route('rfqs.show', $rfq)->with('success', "RFQ {$rfq->number} created and invited vendors notified.");
    }

    public function show(Request $request, Rfq $rfq): View
    {
        $this->authorize('view', $rfq);

        $rfq->syncDeadlineStatusIfExpired();
        $rfq->load(['purchaseRequisition.items', 'purchaseRequisition.department', 'vendors', 'purchaseOrder']);

        // Never load quote prices while sealed; only load vendor submission status (yes/no)
        $submittedVendorIds = $rfq->quotes()->pluck('vendor_id')->all();

        $matrix = null;
        if ($request->user()->can('compare', $rfq)) {
            $matrix = $this->rfqService->comparisonMatrix($rfq, $request->user());
        }

        return view('rfqs.show', compact('rfq', 'submittedVendorIds', 'matrix'));
    }

    public function quotesIndex(Request $request, Rfq $rfq): JsonResponse
    {
        $this->authorize('view', $rfq);
        $rfq->syncDeadlineStatusIfExpired();
        $this->authorize('viewAny', [RfqQuote::class, $rfq]);

        $quotes = RfqQuote::visibleTo($request->user())
            ->where('rfq_id', $rfq->id)
            ->with(['vendor:id,company_name,email', 'items.prItem'])
            ->get();

        return response()->json(['data' => $quotes]);
    }

    public function publish(Request $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('publish', $rfq);

        $this->rfqService->publish($rfq, $request->user());

        return back()->with('success', "RFQ {$rfq->number} published.");
    }

    public function extendDeadline(ExtendRfqDeadlineRequest $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('extendDeadline', $rfq);

        $tz = $request->user()->organization->timezone ?? 'UTC';
        $newDeadlineUtc = Carbon::parse($request->validated('deadline_at'), $tz)->setTimezone('UTC');

        $this->rfqService->extendDeadline($rfq, $request->user(), $newDeadlineUtc);

        return back()->with('success', 'RFQ deadline extended.');
    }

    public function cancel(Request $request, Rfq $rfq): RedirectResponse
    {
        $this->authorize('cancel', $rfq);

        $this->rfqService->cancel($rfq, $request->user());

        return redirect()->route('rfqs.index')->with('success', "RFQ {$rfq->number} cancelled.");
    }

    public function compare(Request $request, Rfq $rfq): View
    {
        $rfq->syncDeadlineStatusIfExpired();
        $this->authorize('compare', $rfq);

        $rfq->load(['purchaseRequisition.items', 'vendors']);
        $matrix = $this->rfqService->comparisonMatrix($rfq, $request->user());

        return view('rfqs.compare', compact('rfq', 'matrix'));
    }

    public function award(AwardRfqRequest $request, Rfq $rfq): RedirectResponse
    {
        $rfq->syncDeadlineStatusIfExpired();
        $this->authorize('award', $rfq);

        $quote = RfqQuote::visibleTo($request->user())
            ->where('rfq_id', $rfq->id)
            ->findOrFail($request->integer('rfq_quote_id'));

        $po = $this->awardService->award(
            $rfq,
            $quote,
            $request->user(),
            $request->validated('award_justification')
        );

        return redirect()->route('purchase-orders.show', $po)->with(
            'success',
            "Awarded RFQ {$rfq->number} to {$quote->vendor->company_name}. PO {$po->number} created and PDF email queued."
        );
    }
}
