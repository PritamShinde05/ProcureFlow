<?php

namespace App\Http\Controllers;

use App\Enums\PrStatus;
use App\Http\Requests\StoreRequisitionRequest;
use App\Models\PurchaseRequisition;
use App\Services\BudgetService;
use App\Services\RequisitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequisitionController extends Controller
{
    public function __construct(
        private readonly RequisitionService $requisitionService,
        private readonly BudgetService $budgetService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PurchaseRequisition::class);
        $user = $request->user();

        $query = PurchaseRequisition::with(['department', 'requester', 'approver'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('number', 'like', $term)->orWhere('title', 'like', $term));
            });

        if ($user->role === \App\Enums\UserRole::EMPLOYEE) {
            $query->where('requester_id', $user->id);
        } elseif ($user->role === \App\Enums\UserRole::DEPARTMENT_APPROVER) {
            $query->where('department_id', $user->department_id);
        } elseif ($user->role === \App\Enums\UserRole::PROCUREMENT_OFFICER) {
            $query->whereIn('status', [
                PrStatus::APPROVED->value,
                PrStatus::RFQ_CREATED->value,
                PrStatus::PO_CREATED->value,
                PrStatus::CLOSED->value,
            ]);
        }

        $requisitions = $query->latest()->paginate(25)->withQueryString();
        $statuses = PrStatus::cases();

        return view('requisitions.index', compact('requisitions', 'statuses'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PurchaseRequisition::class);

        $department = $request->user()->department;
        abort_unless($department !== null, 403, 'Assign a department before creating requisitions.');

        $budget = $this->budgetService->summary($department);

        return view('requisitions.create', compact('department', 'budget'));
    }

    public function store(StoreRequisitionRequest $request): RedirectResponse
    {
        $this->authorize('create', PurchaseRequisition::class);

        $submitNow = $request->input('action') === 'submit';
        $pr = $this->requisitionService->create($request->user(), $request->validated(), $submitNow);

        $message = $submitNow
            ? "Purchase Requisition {$pr->number} submitted for approval."
            : "Purchase Requisition {$pr->number} saved as draft.";

        return redirect()->route('requisitions.show', $pr)->with('success', $message);
    }

    public function show(PurchaseRequisition $requisition): View
    {
        $this->authorize('view', $requisition);

        $requisition->load(['department', 'requester', 'approver', 'items', 'rfq.purchaseOrder']);
        $budget = $this->budgetService->summary($requisition->department, $requisition->fiscal_year, $requisition->fiscal_quarter);

        return view('requisitions.show', compact('requisition', 'budget'));
    }

    public function edit(PurchaseRequisition $requisition): View
    {
        $this->authorize('update', $requisition);

        $requisition->load(['items', 'department']);
        $budget = $this->budgetService->summary($requisition->department, $requisition->fiscal_year, $requisition->fiscal_quarter);

        return view('requisitions.edit', compact('requisition', 'budget'));
    }

    public function update(StoreRequisitionRequest $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('update', $requisition);

        $submitNow = $request->input('action') === 'submit';
        $pr = $this->requisitionService->updateDraft($requisition, $request->validated(), $submitNow);

        return redirect()->route('requisitions.show', $pr)->with(
            'success',
            $submitNow ? "Requisition {$pr->number} submitted." : "Draft {$pr->number} updated."
        );
    }

    public function submit(Request $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('submit', $requisition);

        $this->requisitionService->submit($requisition, $request->user());

        return redirect()->route('requisitions.show', $requisition)->with('success', "Requisition {$requisition->number} submitted for approval.");
    }

    public function cancel(Request $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('cancel', $requisition);

        $this->requisitionService->cancel($requisition, $request->user());

        return redirect()->route('requisitions.show', $requisition)->with('success', "Requisition {$requisition->number} cancelled.");
    }
}
