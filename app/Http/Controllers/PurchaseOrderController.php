<?php

namespace App\Http\Controllers;

use App\Enums\EmailStatus;
use App\Enums\PoStatus;
use App\Enums\UserRole;
use App\Jobs\SendPurchaseOrder;
use App\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseOrder::class);
        $user = $request->user();

        $query = PurchaseOrder::with(['vendor', 'rfq.purchaseRequisition.department'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('number', 'like', $term)
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('company_name', 'like', $term)));
            });

        if ($user->hasRole(UserRole::EMPLOYEE)) {
            $query->whereHas('rfq.purchaseRequisition', fn ($q) => $q->where('requester_id', $user->id));
        }

        $purchaseOrders = $query->latest()->paginate(25)->withQueryString();
        $statuses = PoStatus::cases();

        return view('purchase-orders.index', compact('purchaseOrders', 'statuses'));
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('view', $purchaseOrder);

        $purchaseOrder->load([
            'vendor',
            'creator',
            'items',
            'rfq.purchaseRequisition.department',
            'goodsReceiptNotes.items',
            'invoices',
        ]);

        return view('purchase-orders.show', compact('purchaseOrder'));
    }

    public function resendEmail(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('resendEmail', $purchaseOrder);

        $purchaseOrder->update([
            'email_status' => EmailStatus::PENDING,
            'email_error' => null,
        ]);

        SendPurchaseOrder::dispatch($purchaseOrder);

        return back()->with('success', "Purchase Order {$purchaseOrder->number} PDF email re-queued.");
    }
}
