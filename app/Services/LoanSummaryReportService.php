<?php

namespace App\Services;

use App\Models\EmployeeLoan;
use App\Models\LoanDeduction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LoanSummaryReportService
{
    public function rows(array $filters): Collection
    {
        $companyId = (int) $filters['company_id'];
        $employeeQuery = mb_strtolower(trim((string) ($filters['employee_query'] ?? '')));
        $activeOnly = (bool) ($filters['active_only'] ?? true);
        $departmentId = (int) ($filters['department_id'] ?? 0);
        $asOfDate = Carbon::parse($filters['as_of_date']);

        return EmployeeLoan::query()
            ->with(['employee.department', 'deductions.payrollRun'])
            ->where('company_id', $companyId)
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->when($departmentId > 0, fn ($query) => $query->whereHas('employee', fn ($employeeQueryBuilder) => $employeeQueryBuilder->where('department_id', $departmentId)))
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (EmployeeLoan $loan) => $this->decorateLoan($loan, $asOfDate))
            ->filter(function (array $row) use ($employeeQuery): bool {
                if ($employeeQuery === '') {
                    return true;
                }

                foreach ([
                    mb_strtolower((string) ($row['employee_name'] ?? '')),
                    mb_strtolower((string) ($row['employee_code'] ?? '')),
                ] as $haystack) {
                    if ($haystack !== '' && str_contains($haystack, $employeeQuery)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();
    }

    public function summary(Collection $rows): array
    {
        return [
            'count' => $rows->count(),
            'active_count' => $rows->where('is_active', true)->count(),
            'total_amount' => round((float) $rows->sum('amount'), 2),
            'deducted_total' => round((float) $rows->sum('deducted_total'), 2),
            'remaining_total' => round((float) $rows->sum('remaining_balance'), 2),
            'due_this_month_total' => round((float) $rows->sum('due_this_month'), 2),
        ];
    }

    private function decorateLoan(EmployeeLoan $loan, Carbon $asOfDate): array
    {
        $deductions = $loan->deductions;
        $deductedTotal = (float) $deductions->sum('amount');
        $deductedCount = (int) $deductions->count();
        $remainingInstallments = max(0, (int) $loan->installment_months - $deductedCount);
        $remainingBalance = max(0, round((float) $loan->amount - $deductedTotal, 2));

        $eligibleMonths = max(
            0,
            $loan->start_date
                ? $loan->start_date->copy()->startOfMonth()->diffInMonths($asOfDate->copy()->startOfMonth()) + 1
                : 0
        );
        $expectedInstallments = min((int) $loan->installment_months, $eligibleMonths);
        $dueInstallments = max(0, $expectedInstallments - $deductedCount);
        $dueThisMonth = round(min($remainingBalance, $dueInstallments * (float) $loan->monthly_installment), 2);

        return [
            'loan' => $loan,
            'employee_name' => $loan->employee->name ?? '-',
            'employee_code' => $loan->employee->employee_code ?? '-',
            'department_name' => $loan->employee->department->name ?? '-',
            'amount' => round((float) $loan->amount, 2),
            'monthly_installment' => round((float) $loan->monthly_installment, 2),
            'installment_months' => (int) $loan->installment_months,
            'deducted_count' => $deductedCount,
            'deducted_total' => round($deductedTotal, 2),
            'remaining_installments' => $remainingInstallments,
            'remaining_balance' => $remainingBalance,
            'due_this_month' => $dueThisMonth,
            'is_active' => (bool) $loan->is_active,
            'start_date' => $loan->start_date,
        ];
    }
}
