<?php

namespace App\Services;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Support\Collection;

class PayrollReportService
{
    public function filterRunItems(PayrollRun $run, array $filters = []): Collection
    {
        $items = $run->relationLoaded('items')
            ? $run->items
            : $run->items()->with(['employee.department', 'employee.shift', 'employee.shifts'])->get();

        $departmentId = (int) ($filters['department_id'] ?? 0);
        $shiftId = (int) ($filters['shift_id'] ?? 0);
        $employeeQuery = mb_strtolower(trim((string) ($filters['employee_query'] ?? '')));

        return $items
            ->filter(function (PayrollItem $item) use ($departmentId, $shiftId, $employeeQuery): bool {
                $employee = $item->employee;

                if (! $employee) {
                    return false;
                }

                if ($departmentId > 0 && (int) $employee->department_id !== $departmentId) {
                    return false;
                }

                if ($shiftId > 0 && (int) $employee->shift_id !== $shiftId) {
                    $assignedShiftIds = $employee->relationLoaded('shifts')
                        ? $employee->shifts->pluck('id')->map(fn ($id) => (int) $id)->all()
                        : $employee->shifts()->pluck('shifts.id')->map(fn ($id) => (int) $id)->all();

                    if (! in_array($shiftId, $assignedShiftIds, true)) {
                        return false;
                    }
                }

                if ($employeeQuery !== '') {
                    $haystacks = [
                        mb_strtolower((string) $employee->name),
                        mb_strtolower((string) $employee->employee_code),
                        mb_strtolower((string) $employee->biometric_code),
                    ];

                    foreach ($haystacks as $haystack) {
                        if ($haystack !== '' && str_contains($haystack, $employeeQuery)) {
                            return true;
                        }
                    }

                    return false;
                }

                return true;
            })
            ->values();
    }

    public function summarize(Collection $items): array
    {
        $gross = $items->sum(fn (PayrollItem $item): float => (float) $item->base_salary + (float) $item->bonus + (float) $item->overtime_pay);
        $deductions = $items->sum(
            fn (PayrollItem $item): float => (float) $item->delay_deduction
                + (float) $item->early_leave_deduction
                + (float) $item->absence_deduction
                + (float) $item->insurance_deduction
                + (float) $item->admin_deduction
                + (float) $item->cl_deduction
                + (float) $item->loan_deduction
        );

        return [
            'employees_count' => $items->count(),
            'gross_total' => round($gross, 2),
            'deductions_total' => round($deductions, 2),
            'net_total' => round((float) $items->sum('net_salary'), 2),
            'overtime_total' => round((float) $items->sum('overtime_pay'), 2),
            'bonus_total' => round((float) $items->sum('bonus'), 2),
            'paid_bonus_total' => round((float) $items->sum('paid_bonus_total'), 2),
            'absence_days_total' => (int) $items->sum('absence_days'),
            'delay_minutes_total' => (int) $items->sum('delay_minutes'),
            'early_leave_minutes_total' => (int) $items->sum('early_leave_minutes'),
        ];
    }

    public function otherDeductions(PayrollItem $item): float
    {
        return round(
            (float) $item->insurance_deduction
            + (float) $item->admin_deduction
            + (float) $item->cl_deduction
            + (float) $item->early_leave_deduction
            + (float) $item->loan_deduction,
            2
        );
    }
}
