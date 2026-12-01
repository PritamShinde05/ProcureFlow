<?php

namespace App\Services;

use App\Enums\PrStatus;
use App\Enums\UserRole;
use App\Jobs\NotifyApprover;
use App\Models\Department;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Notifications\PrDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequisitionService
{
    public function __construct(private readonly BudgetService $budgetService) {}

    public function create(User $requester, array $data, bool $submitNow = false): PurchaseRequisition
    {
        return DB::transaction(function () use ($requester, $data, $submitNow): PurchaseRequisition {
            $department = Department::findOrFail($requester->department_id);
            $quarter = $requester->organization->currentFiscalQuarter();

            $sequence = PurchaseRequisition::withoutGlobalScopes()
                ->where('organization_id', $requester->organization_id)
                ->count() + 1;

            $pr = PurchaseRequisition::create([
                'organization_id' => $requester->organization_id,
                'department_id' => $department->id,
                'requester_id' => $requester->id,
                'number' => sprintf('PR-%s-%04d', now()->format('Y'), $sequence),
                'title' => $data['title'],
                'justification' => $data['justification'],
                'status' => PrStatus::DRAFT,
                'total' => '0.00',
                'fiscal_year' => $quarter['year'],
                'fiscal_quarter' => $quarter['quarter'],
            ]);

            $this->syncItems($pr, $data['items']);

            if ($submitNow) {
                $this->submit($pr, $requester);
            }

            return $pr->fresh(['items', 'department', 'requester', 'approver']);
        });
    }

    public function updateDraft(PurchaseRequisition $pr, array $data, bool $submitNow = false): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $data, $submitNow): PurchaseRequisition {
            $pr->update([
                'title' => $data['title'],
                'justification' => $data['justification'],
            ]);

            $this->syncItems($pr, $data['items']);

            if ($submitNow) {
                $this->submit($pr, $pr->requester);
            }

            return $pr->fresh(['items', 'department', 'requester', 'approver']);
        });
    }

    public function submit(PurchaseRequisition $pr, User $actor): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $actor): PurchaseRequisition {
            $pr = PurchaseRequisition::lockForUpdate()->with(['department.organization', 'items'])->findOrFail($pr->id);

            if ($pr->status !== PrStatus::DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft requisitions can be submitted.',
                ]);
            }

            if ($pr->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Add at least one line item before submitting.',
                ]);
            }

            $remaining = $this->budgetService->remainingBudget($pr->department, $pr->fiscal_year, $pr->fiscal_quarter);

            if (bccomp((string) $pr->total, $remaining, 2) === 1) {
                throw ValidationException::withMessages([
                    'budget' => sprintf(
                        'Requisition total ($%s) exceeds remaining department quarterly budget ($%s).',
                        number_format((float) $pr->total, 2),
                        number_format((float) $remaining, 2)
                    ),
                ]);
            }

            $approver = $this->resolveApprover($pr);

            $pr->update([
                'status' => PrStatus::SUBMITTED,
                'approver_id' => $approver?->id,
                'submitted_at' => now(),
            ]);

            AuditService::record($actor, 'purchase_requisition.submitted', $pr, ['status' => PrStatus::DRAFT->value], [
                'status' => PrStatus::SUBMITTED->value,
                'approver_id' => $approver?->id,
            ]);

            if ($approver) {
                NotifyApprover::dispatch($pr, $approver)->afterCommit();
            }

            return $pr->fresh(['department', 'requester', 'approver', 'items']);
        });
    }

    public function approve(PurchaseRequisition $pr, User $approver): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $approver): PurchaseRequisition {
            $pr = PurchaseRequisition::lockForUpdate()->with(['department', 'requester'])->findOrFail($pr->id);

            if ($pr->requester_id === $approver->id) {
                abort(403, 'Approvers cannot approve their own purchase requisition.');
            }

            if ($pr->status !== PrStatus::SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'This requisition is not pending approval.',
                ]);
            }

            // Re-check remaining budget at approval time to prevent race conditions
            $remaining = $this->budgetService->remainingBudget($pr->department, $pr->fiscal_year, $pr->fiscal_quarter);
            if (bccomp((string) $pr->total, $remaining, 2) === 1) {
                throw ValidationException::withMessages([
                    'budget' => sprintf(
                        'Cannot approve: PR total ($%s) exceeds remaining department budget ($%s).',
                        number_format((float) $pr->total, 2),
                        number_format((float) $remaining, 2)
                    ),
                ]);
            }

            $pr->update([
                'status' => PrStatus::APPROVED,
                'approver_id' => $approver->id,
                'decided_at' => now(),
                'rejection_reason' => null,
            ]);

            AuditService::record($approver, 'purchase_requisition.approved', $pr, ['status' => PrStatus::SUBMITTED->value], [
                'status' => PrStatus::APPROVED->value,
                'reserved_amount' => $pr->total,
            ]);

            $pr->requester->notify(new PrDecisionNotification($pr));

            return $pr->fresh(['department', 'requester', 'approver']);
        });
    }

    public function reject(PurchaseRequisition $pr, User $approver, string $reason): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $approver, $reason): PurchaseRequisition {
            $pr = PurchaseRequisition::lockForUpdate()->with('requester')->findOrFail($pr->id);

            if ($pr->requester_id === $approver->id) {
                abort(403, 'Approvers cannot reject their own purchase requisition.');
            }

            if ($pr->status !== PrStatus::SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Only submitted requisitions can be rejected.',
                ]);
            }

            $pr->update([
                'status' => PrStatus::REJECTED,
                'approver_id' => $approver->id,
                'decided_at' => now(),
                'rejection_reason' => $reason,
            ]);

            AuditService::record($approver, 'purchase_requisition.rejected', $pr, ['status' => PrStatus::SUBMITTED->value], [
                'status' => PrStatus::REJECTED->value,
                'rejection_reason' => $reason,
            ]);

            $pr->requester->notify(new PrDecisionNotification($pr));

            return $pr->fresh(['department', 'requester', 'approver']);
        });
    }

    public function cancel(PurchaseRequisition $pr, User $actor): PurchaseRequisition
    {
        return DB::transaction(function () use ($pr, $actor): PurchaseRequisition {
            $pr = PurchaseRequisition::lockForUpdate()->findOrFail($pr->id);
            $oldStatus = $pr->status;

            if (! in_array($oldStatus, [PrStatus::DRAFT, PrStatus::SUBMITTED, PrStatus::APPROVED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot cancel a requisition once an RFQ or PO has been created.',
                ]);
            }

            $pr->update([
                'status' => PrStatus::CANCELLED,
            ]);

            AuditService::record($actor, 'purchase_requisition.cancelled', $pr, ['status' => $oldStatus->value], [
                'status' => PrStatus::CANCELLED->value,
            ]);

            return $pr;
        });
    }

    private function syncItems(PurchaseRequisition $pr, array $items): void
    {
        $pr->items()->delete();
        $grandTotal = '0.00';

        foreach ($items as $item) {
            $qty = (int) $item['quantity'];
            $unitPrice = number_format((float) $item['est_unit_price'], 2, '.', '');
            $lineTotal = bcmul((string) $qty, $unitPrice, 2);
            $grandTotal = bcadd($grandTotal, $lineTotal, 2);

            $pr->items()->create([
                'description' => $item['description'],
                'specifications' => $item['specifications'] ?? null,
                'quantity' => $qty,
                'est_unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ]);
        }

        $pr->update(['total' => $grandTotal]);
    }

    private function resolveApprover(PurchaseRequisition $pr): ?User
    {
        if (! $pr->requiresFinanceController()) {
            $deptApprover = User::withoutGlobalScopes()
                ->where('organization_id', $pr->organization_id)
                ->where('department_id', $pr->department_id)
                ->where('role', UserRole::DEPARTMENT_APPROVER->value)
                ->where('is_active', true)
                ->where('id', '!=', $pr->requester_id)
                ->first();

            if ($deptApprover) {
                return $deptApprover;
            }
        }

        return User::withoutGlobalScopes()
            ->where('organization_id', $pr->organization_id)
            ->where('role', UserRole::FINANCE_CONTROLLER->value)
            ->where('is_active', true)
            ->where('id', '!=', $pr->requester_id)
            ->first();
    }
}
