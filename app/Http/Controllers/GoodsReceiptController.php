<?php

namespace App\Http\Controllers;

use App\Enums\GrnType;
use App\Enums\PoStatus;
use App\Http\Requests\StoreGoodsReceiptRequest;
use App\Models\GoodsReceiptNote;
use App\Models\PurchaseOrder;
use App\Services\GoodsReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function __construct(private readonly GoodsReceiptService $grnService) {}

    public function awaitingDelivery(Request $request): View
    {
        $this->authorize('viewAny', GoodsReceiptNote::class);

        $purchaseOrders = PurchaseOrder::whereHas('rfq.purchaseRequisition', fn ($q) => $q->where('requester_id', $request->user()->id))
            ->whereIn('status', [PoStatus::ISSUED->value, PoStatus::PARTIALLY_RECEIVED->value])
            ->with(['vendor', 'items'])
            ->latest()
            ->paginate(25);

        $recentGrns = GoodsReceiptNote::where('received_by', $request->user()->id)
            ->with('purchaseOrder.vendor')
            ->latest()
            ->limit(15)
            ->get();

        return view('grns.awaiting', compact('purchaseOrders', 'recentGrns'));
    }

    public function create(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('create', [GoodsReceiptNote::class, $purchaseOrder]);

        $purchaseOrder->load(['vendor', 'items.grnItems']);

        return view('grns.create', compact('purchaseOrder'));
    }

    public function store(StoreGoodsReceiptRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('create', [GoodsReceiptNote::class, $purchaseOrder]);

        $grn = $this->grnService->recordReceipt($purchaseOrder, $request->user(), $request->validated());

        return redirect()->route('grns.show', $grn)->with('success', "Goods Receipt Note {$grn->number} posted.");
    }

    public function show(GoodsReceiptNote $grn): View
    {
        $this->authorize('view', $grn);

        $grn->load(['purchaseOrder.vendor', 'purchaseOrder.items', 'receiver', 'items.poItem', 'parentGrn', 'adjustments.receiver']);

        return view('grns.show', compact('grn'));
    }

    public function storeAdjustment(StoreGoodsReceiptRequest $request, GoodsReceiptNote $grn): RedirectResponse
    {
        $this->authorize('create', [GoodsReceiptNote::class, $grn->purchaseOrder]);

        $payload = $request->validated();
        $payload['type'] = GrnType::ADJUSTMENT->value;
        $payload['parent_grn_id'] = $grn->id;

        $adjustment = $this->grnService->recordReceipt($grn->purchaseOrder, $request->user(), $payload);

        return redirect()->route('grns.show', $adjustment)->with('success', "Adjustment GRN {$adjustment->number} posted.");
    }
}
