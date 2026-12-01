<?php

namespace App\Services;

use App\Enums\PoStatus;
use App\Enums\PrStatus;
use App\Models\Department;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;

class BudgetService
{
    /**
     * Remaining budget = quarterly_budget minus (sum of PO totals + sum of approved PRs without a PO yet) in current quarter.
     */
    public function summary(Department $department, ?int $year = null, ?int $quarter = null): array
    {
        $org = $department->organization;
        $current = $org->currentFiscalQuarter();
        $targetYear = $year ?? $current['year'];
        $targetQuarter = $quarter ?? $current['quarter'];

        // Approved/sourced PRs in this department & quarter that do NOT yet have a PO
        $reservedPrs = PurchaseRequisition::withoutGlobalScopes()
            // Scoped explicitly by organization_id and department_id for accurate budget math
            ->where('organization_id', $department->organization_id)
            ->where('department_id', $department->id)
            ->where('fiscal_year', $targetYear)
            ->where('fiscal_quarter', $targetQuarter)
            ->whereIn('status', [PrStatus::APPROVED->value, PrStatus::RFQ_CREATED->value])
            ->whereDoesntHave('rfq.purchaseOrder')
            ->sum('total');

        // Active POs belonging to PRs of this department & quarter
        $spentPos = PurchaseOrder::withoutGlobalScopes()
            // Scoped explicitly by organization_id and department_id
            ->where('organization_id', $department->organization_id)
            ->where('status', '!=', PoStatus::CANCELLED->value)
            ->whereHas('rfq.purchaseRequisition', function ($q) use ($department, $targetYear, $targetQuarter): void {
                $q->where('department_id', $department->id)
                    ->where('fiscal_year', $targetYear)
                    ->where('fiscal_quarter', $targetQuarter);
            })
            ->sum('total');

        $quarterlyBudget = $this->formatDecimal($department->quarterly_budget);
        $reserved = $this->formatDecimal($reservedPrs);
        $spent = $this->formatDecimal($spentPos);
        $committed = bcadd($reserved, $spent, 2);
        $remaining = bcsub($quarterlyBudget, $committed, 2);

        $utilizationPct = bccomp($quarterlyBudget, '0.00', 2) === 1
            ? (float) bcmul(bcdiv($committed, $quarterlyBudget, 4), '100', 1)
            : 0.0;

        return [
            'fiscal_year' => $targetYear,
            'fiscal_quarter' => $targetQuarter,
            'quarterly_budget' => $quarterlyBudget,
            'reserved' => $reserved,
            'spent' => $spent,
            'committed' => $committed,
            'remaining' => $remaining,
            'utilization_pct' => min(100.0, max(0.0, $utilizationPct)),
        ];
    }

    public function remainingBudget(Department $department, ?int $year = null, ?int $quarter = null): string
    {
        return $this->summary($department, $year, $quarter)['remaining'];
    }

    private function formatDecimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
