<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\KycStatus;
use App\Enums\PoStatus;
use App\Enums\PrStatus;
use App\Enums\RfqStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\OrganizationVendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\VendorInvoice;
use App\Services\BudgetService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly BudgetService $budgetService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return match ($user->role) {
            UserRole::ORG_ADMIN => $this->adminDashboard($user),
            UserRole::EMPLOYEE => $this->employeeDashboard($user),
            UserRole::DEPARTMENT_APPROVER => $this->approverDashboard($user),
            UserRole::FINANCE_CONTROLLER => $this->financeDashboard($user),
            UserRole::PROCUREMENT_OFFICER => $this->procurementDashboard($user),
            default => abort(403),
        };
    }

    private function adminDashboard($user): View
    {
        $departments = Department::orderBy('name')->get()->map(function (Department $dept) {
            return [
                'department' => $dept,
                'budget' => $this->budgetService->summary($dept),
            ];
        });

        $pendingKycCount = OrganizationVendor::where('kyc_status', KycStatus::PENDING->value)->count();
        $heldInvoiceCount = VendorInvoice::where('status', InvoiceStatus::DISCREPANCY_HOLD->value)->count();
        $recentActivity = AuditLog::with('user')->latest('created_at')->limit(12)->get();

        return view('dashboard.admin', compact('departments', 'pendingKycCount', 'heldInvoiceCount', 'recentActivity'));
    }

    private function employeeDashboard($user): View
    {
        $counts = PurchaseRequisition::where('requester_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $myRequisitions = PurchaseRequisition::where('requester_id', $user->id)
            ->with(['department', 'approver'])
            ->latest()
            ->limit(10)
            ->get();

        $awaitingGrnPos = PurchaseOrder::whereHas('rfq.purchaseRequisition', fn ($q) => $q->where('requester_id', $user->id))
            ->whereIn('status', [PoStatus::ISSUED->value, PoStatus::PARTIALLY_RECEIVED->value])
            ->with('vendor')
            ->latest()
            ->get();

        $budget = $user->department ? $this->budgetService->summary($user->department) : null;

        return view('dashboard.employee', compact('counts', 'myRequisitions', 'awaitingGrnPos', 'budget'));
    }

    private function approverDashboard($user): View
    {
        $department = $user->department;
        $threshold = (string) ($department?->approval_threshold ?? '0.00');

        $pendingPrs = PurchaseRequisition::where('status', PrStatus::SUBMITTED->value)
            ->where('department_id', $user->department_id)
            ->where('requester_id', '!=', $user->id)
            ->whereRaw('total <= ?', [$threshold])
            ->with(['requester', 'department'])
            ->oldest('submitted_at')
            ->get();

        $budget = $department ? $this->budgetService->summary($department) : null;
        $recentDecisions = PurchaseRequisition::where('approver_id', $user->id)
            ->whereIn('status', [PrStatus::APPROVED->value, PrStatus::REJECTED->value])
            ->with('requester')
            ->latest('decided_at')
            ->limit(8)
            ->get();

        return view('dashboard.approver', compact('pendingPrs', 'budget', 'recentDecisions', 'department'));
    }

    private function financeDashboard($user): View
    {
        $pendingApprovals = PurchaseRequisition::where('status', PrStatus::SUBMITTED->value)
            ->where('requester_id', '!=', $user->id)
            ->with(['department', 'requester'])
            ->get()
            ->filter(fn (PurchaseRequisition $pr) => $pr->requiresFinanceController() || $pr->approver_id === $user->id);

        $openPoValue = PurchaseOrder::whereNotIn('status', [PoStatus::CANCELLED->value, PoStatus::CLOSED->value])
            ->sum('total');

        $approvedForPaymentTotal = VendorInvoice::where('status', InvoiceStatus::APPROVED_FOR_PAYMENT->value)
            ->sum('total');

        $holdsByVendor = VendorInvoice::where('status', InvoiceStatus::DISCREPANCY_HOLD->value)
            ->with(['vendor', 'purchaseOrder'])
            ->oldest()
            ->get();

        return view('dashboard.finance', compact('pendingApprovals', 'openPoValue', 'approvedForPaymentTotal', 'holdsByVendor'));
    }

    private function procurementDashboard($user): View
    {
        $approvedPrs = PurchaseRequisition::where('status', PrStatus::APPROVED->value)
            ->with(['department', 'requester'])
            ->oldest('decided_at')
            ->get();

        $closingSoonRfqs = Rfq::where('status', RfqStatus::OPEN->value)
            ->where('deadline_at', '>', now())
            ->orderBy('deadline_at')
            ->withCount('quotes')
            ->limit(10)
            ->get();

        $readyToAwardRfqs = Rfq::where('status', RfqStatus::CLOSED->value)
            ->orWhere(function ($q): void {
                $q->where('status', RfqStatus::OPEN->value)->where('deadline_at', '<=', now());
            })
            ->withCount('quotes')
            ->orderBy('deadline_at')
            ->get();

        return view('dashboard.procurement', compact('approvedPrs', 'closingSoonRfqs', 'readyToAwardRfqs'));
    }
}
