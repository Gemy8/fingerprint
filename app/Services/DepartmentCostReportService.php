<?php

namespace App\Services;

use App\Models\PayrollRun;
use Illuminate\Support\Collection;

class DepartmentCostReportService
{
    public function rows(PayrollRun $run): Collection
    {
        $items = $run->relationLoaded('items')
            ? $run->items
            : $run->items()->with(['employee.department'])->get();

        return $items
            ->groupBy(fn ($item) => (string) ($item->employee->department->id ?? 0))
            ->map(function (Collection $group) {
                $sample = $group->first();
                $department = $sample?->employee?->department;

                $baseTotal = (float) $group->sum('base_salary');
                $bonusTotal = (float) $group->sum('bonus');
                $overtimeTotal = (float) $group->sum('overtime_pay');
                $delayTotal = (float) $group->sum('delay_deduction');
                $earlyLeaveTotal = (float) $group->sum('early_leave_deduction');
                $absenceTotal = (float) $group->sum('absence_deduction');
                $insuranceTotal = (float) $group->sum('insurance_deduction');
                $adminTotal = (float) $group->sum('admin_deduction');
                $clTotal = (float) $group->sum('cl_deduction');
                $loanTotal = (float) $group->sum('loan_deduction');
                $netTotal = (float) $group->sum('net_salary');

                return [
                    'department_name' => $department->name ?? 'بدون قسم',
                    'employees_count' => $group->count(),
                    'base_total' => round($baseTotal, 2),
                    'bonus_total' => round($bonusTotal, 2),
                    'overtime_total' => round($overtimeTotal, 2),
                    'delay_total' => round($delayTotal, 2),
                    'early_leave_total' => round($earlyLeaveTotal, 2),
                    'absence_total' => round($absenceTotal, 2),
                    'insurance_total' => round($insuranceTotal, 2),
                    'admin_total' => round($adminTotal, 2),
                    'cl_total' => round($clTotal, 2),
                    'loan_total' => round($loanTotal, 2),
                    'deductions_total' => round($delayTotal + $earlyLeaveTotal + $absenceTotal + $insuranceTotal + $adminTotal + $clTotal + $loanTotal, 2),
                    'net_total' => round($netTotal, 2),
                ];
            })
            ->sortByDesc('net_total')
            ->values();
    }

    public function summary(Collection $rows): array
    {
        return [
            'departments_count' => $rows->count(),
            'employees_count' => (int) $rows->sum('employees_count'),
            'base_total' => round((float) $rows->sum('base_total'), 2),
            'overtime_total' => round((float) $rows->sum('overtime_total'), 2),
            'bonus_total' => round((float) $rows->sum('bonus_total'), 2),
            'deductions_total' => round((float) $rows->sum('deductions_total'), 2),
            'net_total' => round((float) $rows->sum('net_total'), 2),
        ];
    }
}
