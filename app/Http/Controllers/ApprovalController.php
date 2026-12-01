<?php

namespace App\Http\Controllers;

use App\Enums\PrStatus;
use App\Enums\UserRole;
use App\Http\Requests\RejectRequisitionRequest;
use App\Models\Department;
use App\Models\PurchaseRequisition;
use App\Services\BudgetService;
use App\Services\RequisitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly RequisitionService $requisitionService,
        private readonly BudgetService $budgetService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole(UserRole::DEPARTMENT_APPROVER, UserRole::FINANCE_CONTROLLER), 403);

        $pending = PurchaseRequisition::where('status', PrStatus::SUBMITTED->value)
            ->where('requester_id', '!=', $user->id)
            ->with(['department', 'requester'])
            ->oldest('submitted_at')
            ->get()
            ->filter(fn (PurchaseRequisition $pr) => $user->can('approve', $pr));

        $budgets = [];
        foreach ($pending as $pr) {
            if (! isset($budgets[$pr->department_id])) {
                $budgets[$pr->department_id] = $this->budgetService->summary($pr->department);
            }
        }

        return view('approvals.index', compact('pending', 'budgets'));
    }

    public function show(Request $request, PurchaseRequisition $requisition): View
    {
        $user = $request->user();
        abort_unless($user->hasRole(UserRole::DEPARTMENT_APPROVER, UserRole::FINANCE_CONTROLLER), 403);
        $this->authorize('view', $requisition);

        $requisition->load(['department', 'requester', 'approver', 'items']);
        $budget = $this->budgetService->summary($requisition->department, $requisition->fiscal_year, $requisition->fiscal_quarter);

        return view('approvals.show', compact('requisition', 'budget'));
    }

    public function approve(Request $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('approve', $requisition);

        $this->requisitionService->approve($requisition, $request->user());

        return redirect()->route('approvals.index')->with('success', "PR {$requisition->number} approved and budget reserved.");
    }

    public function reject(RejectRequisitionRequest $request, PurchaseRequisition $requisition): RedirectResponse
    {
        $this->authorize('reject', $requisition);

        $this->requisitionService->reject($requisition, $request->user(), $request->validated('rejection_reason'));

        return redirect()->route('approvals.index')->with('success', "PR {$requisition->number} rejected.");
    }

    public function budgets(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole(UserRole::DEPARTMENT_APPROVER, UserRole::FINANCE_CONTROLLER), 403);

        $departments = $user->hasRole(UserRole::FINANCE_CONTROLLER)
            ? Department::orderBy('name')->get()
            : Department::where('id', $user->department_id)->get();

        $selectedDept = $request->filled('department_id')
            ? $departments->firstWhere('id', $request->integer('department_id')) ?? $departments->first()
            : $departments->first();

        $orgQuarter = $user->organization->currentFiscalQuarter();
        $year = $request->integer('fiscal_year', $orgQuarter['year']);
        $quarter = $request->integer('fiscal_quarter', $orgQuarter['quarter']);

        $budget = $selectedDept ? $this->budgetService->summary($selectedDept, $year, $quarter) : null;

        $approvedPrs = $selectedDept
            ? PurchaseRequisition::where('department_id', $selectedDept->id)
                ->where('fiscal_year', $year)
                ->where('fiscal_quarter', $quarter)
                ->whereIn('status', [PrStatus::APPROVED->value, PrStatus::RFQ_CREATED->value, PrStatus::PO_CREATED->value, PrStatus::CLOSED->value])
                ->with(['requester', 'rfq.purchaseOrder'])
                ->latest()
                ->paginate(25)
                ->withQueryString()
            : collect();

        return view('approvals.budgets', compact('departments', 'selectedDept', 'budget', 'approvedPrs', 'year', 'quarter'));
    }
}
