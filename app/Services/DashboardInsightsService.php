<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardInsightsService
{
    public function normalizeFilters(array $filters): array
    {
        $companyId = (int) ($filters['company_id'] ?? 0);
        $fallbackCompanyId = (int) Company::query()->value('id');
        $todayCairo = now('Africa/Cairo');

        $companyId = Company::query()->whereKey($companyId)->value('id') ?? $fallbackCompanyId;

        $startDate = Carbon::parse($filters['period_start'] ?? $todayCairo->copy()->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['period_end'] ?? $todayCairo->toDateString())->endOfDay();

        if ($endDate->lessThan($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [
            'company_id' => $companyId,
            'company' => $companyId ? Company::query()->find($companyId) : null,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    public function overview(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $attendanceRows = $this->attendanceBaseQuery($filters)
            ->get([
                'work_date',
                'status',
                'check_in_time',
                'late_minutes',
                'overtime_minutes',
                'overtime_approved_at',
            ]);

        $activeEmployees = Employee::query()
            ->where('company_id', $filters['company_id'])
            ->where('status', true)
            ->count();

        $attendedCount = $attendanceRows->filter(fn (Attendance $attendance): bool => ! is_null($attendance->check_in_time))->count();
        $lateCount = $attendanceRows->filter(fn (Attendance $attendance): bool => (int) $attendance->late_minutes > 0)->count();
        $absentCount = $attendanceRows->filter(fn (Attendance $attendance): bool => in_array($attendance->status, ['absent', 'missing_check_in', 'missing_check_out'], true))->count();
        $pendingOvertimeCount = $attendanceRows
            ->filter(fn (Attendance $attendance): bool => (int) $attendance->overtime_minutes > 0 && is_null($attendance->overtime_approved_at))
            ->count();
        $approvedOvertimeHours = round(
            $attendanceRows
                ->filter(fn (Attendance $attendance): bool => ! is_null($attendance->overtime_approved_at))
                ->sum('overtime_minutes') / 60,
            1,
        );

        $pendingLeaves = LeaveRequest::query()
            ->where('company_id', $filters['company_id'])
            ->where('status', 'pending')
            ->whereDate('start_date', '<=', $filters['end_date']->toDateString())
            ->whereDate('end_date', '>=', $filters['start_date']->toDateString())
            ->count();

        $activeLoans = EmployeeLoan::query()
            ->where('company_id', $filters['company_id'])
            ->where('is_active', true)
            ->count();

        $payrollRun = $this->payrollRunForPeriod($filters);
        $attendanceRate = $attendanceRows->isEmpty() ? 0 : round(($attendedCount / $attendanceRows->count()) * 100, 1);

        return [
            'filters' => $filters,
            'company_count' => Company::query()->count(),
            'active_employees' => $activeEmployees,
            'attendance_rate' => $attendanceRate,
            'attended_count' => $attendedCount,
            'late_count' => $lateCount,
            'absent_count' => $absentCount,
            'pending_over_time_count' => $pendingOvertimeCount,
            'approved_overtime_hours' => $approvedOvertimeHours,
            'pending_leaves' => $pendingLeaves,
            'active_loans' => $activeLoans,
            'net_payroll' => (float) ($payrollRun?->net_total ?? 0),
            'deductions_total' => (float) ($payrollRun?->deductions_total ?? 0),
            'gross_total' => (float) ($payrollRun?->gross_total ?? 0),
            'payroll_run' => $payrollRun,
        ];
    }

    public function attendanceTrend(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $rows = $this->attendanceBaseQuery($filters)
            ->get(['work_date', 'status', 'check_in_time', 'late_minutes']);

        $grouped = $rows->groupBy(fn (Attendance $attendance): string => $attendance->work_date->toDateString());
        $labels = [];
        $attendedSeries = [];
        $lateSeries = [];
        $absentSeries = [];

        foreach (CarbonPeriod::create($filters['start_date']->copy()->startOfDay(), $filters['end_date']->copy()->startOfDay()) as $date) {
            $key = $date->toDateString();
            $dayRows = $grouped->get($key, collect());

            $labels[] = $date->format('d/m');
            $attendedSeries[] = $dayRows->filter(fn (Attendance $attendance): bool => ! is_null($attendance->check_in_time))->count();
            $lateSeries[] = $dayRows->filter(fn (Attendance $attendance): bool => (int) $attendance->late_minutes > 0)->count();
            $absentSeries[] = $dayRows->filter(fn (Attendance $attendance): bool => in_array($attendance->status, ['absent', 'missing_check_in', 'missing_check_out'], true))->count();
        }

        return [
            'labels' => $labels,
            'attended' => $attendedSeries,
            'late' => $lateSeries,
            'absent' => $absentSeries,
        ];
    }

    public function payrollComposition(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $run = $this->payrollRunForPeriod($filters);

        if (! $run) {
            return [
                'labels' => ['الأساسي', 'المكافآت', 'الإضافي', 'الخصومات'],
                'datasets' => [0, 0, 0, 0],
            ];
        }

        $items = $run->items()->get([
            'base_salary',
            'bonus',
            'overtime_pay',
            'delay_deduction',
            'early_leave_deduction',
            'absence_deduction',
            'insurance_deduction',
            'admin_deduction',
            'cl_deduction',
            'loan_deduction',
        ]);

        $deductions = $items->sum(fn ($item) => (float) $item->delay_deduction
            + (float) $item->early_leave_deduction
            + (float) $item->absence_deduction
            + (float) $item->insurance_deduction
            + (float) $item->admin_deduction
            + (float) $item->cl_deduction
            + (float) $item->loan_deduction);

        return [
            'labels' => ['الأساسي', 'المكافآت', 'الإضافي', 'الخصومات'],
            'datasets' => [
                round((float) $items->sum('base_salary'), 2),
                round((float) $items->sum('bonus'), 2),
                round((float) $items->sum('overtime_pay'), 2),
                round((float) $deductions, 2),
            ],
        ];
    }

    public function departmentCosts(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $run = $this->payrollRunForPeriod($filters);

        if (! $run) {
            return [
                'labels' => [],
                'net_totals' => [],
            ];
        }

        $groups = $run->items()
            ->with('employee.department')
            ->get()
            ->groupBy(fn ($item): string => $item->employee?->department?->name ?: 'بدون قسم')
            ->map(fn (Collection $items): float => round((float) $items->sum('net_salary'), 2))
            ->sortDesc()
            ->take(8);

        return [
            'labels' => $groups->keys()->values()->all(),
            'net_totals' => $groups->values()->all(),
        ];
    }

    public function leaveStatuses(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);

        $rows = LeaveRequest::query()
            ->where('company_id', $filters['company_id'])
            ->whereDate('start_date', '<=', $filters['end_date']->toDateString())
            ->whereDate('end_date', '>=', $filters['start_date']->toDateString())
            ->get(['status']);

        return [
            'labels' => ['قيد المراجعة', 'معتمدة', 'مرفوضة'],
            'datasets' => [
                $rows->where('status', 'pending')->count(),
                $rows->where('status', 'approved')->count(),
                $rows->where('status', 'rejected')->count(),
            ],
        ];
    }

    public function netPayrollTrend(array $filters, int $limit = 6): array
    {
        $filters = $this->normalizeFilters($filters);

        $runs = PayrollRun::query()
            ->where('company_id', $filters['company_id'])
            ->orderByDesc('period_end')
            ->limit($limit)
            ->get(['period', 'period_end', 'net_total'])
            ->reverse()
            ->values();

        return [
            'labels' => $runs
                ->map(fn (PayrollRun $run): string => $run->period_end?->format('m/Y') ?: $run->period)
                ->all(),
            'datasets' => $runs
                ->map(fn (PayrollRun $run): float => round((float) $run->net_total, 2))
                ->all(),
        ];
    }

    public function recentExceptionsQuery(array $filters): Builder
    {
        $filters = $this->normalizeFilters($filters);

        return $this->attendanceBaseQuery($filters)
            ->with(['employee.department', 'shift'])
            ->where(function (Builder $query): void {
                $query
                    ->where('status', 'absent')
                    ->orWhere('status', 'missing_check_in')
                    ->orWhere('status', 'missing_check_out')
                    ->orWhere('status', 'wrong_shift')
                    ->orWhere('status', 'rejected_leave')
                    ->orWhere('late_minutes', '>', 0)
                    ->orWhere('early_leave_minutes', '>', 0)
                    ->orWhere(function (Builder $nested): void {
                        $nested->where('overtime_minutes', '>', 0)->whereNull('overtime_approved_at');
                    });
            })
            ->latest('work_date');
    }

    public function pendingLeaveRequestsQuery(array $filters): Builder
    {
        $filters = $this->normalizeFilters($filters);

        return LeaveRequest::query()
            ->with(['employee.department', 'approver'])
            ->where('company_id', $filters['company_id'])
            ->where('status', 'pending')
            ->whereDate('start_date', '<=', $filters['end_date']->toDateString())
            ->whereDate('end_date', '>=', $filters['start_date']->toDateString())
            ->latest('start_date');
    }

    public function companyOptions(): array
    {
        return Company::query()->pluck('name', 'id')->all();
    }

    public function periodLabel(array $filters): string
    {
        $filters = $this->normalizeFilters($filters);

        return $filters['start_date']->format('Y-m-d') . ' - ' . $filters['end_date']->format('Y-m-d');
    }

    public function companyName(array $filters): string
    {
        $filters = $this->normalizeFilters($filters);

        return $filters['company']?->name ?: 'بدون شركة';
    }

    protected function attendanceBaseQuery(array $filters): Builder
    {
        return Attendance::query()
            ->where('company_id', $filters['company_id'])
            ->whereBetween('work_date', [
                $filters['start_date']->toDateString(),
                $filters['end_date']->toDateString(),
            ]);
    }

    protected function payrollRunForPeriod(array $filters): ?PayrollRun
    {
        $exactRun = PayrollRun::query()
            ->where('company_id', $filters['company_id'])
            ->whereDate('period_start', $filters['start_date']->toDateString())
            ->whereDate('period_end', $filters['end_date']->toDateString())
            ->first();

        if ($exactRun) {
            return $exactRun;
        }

        return PayrollRun::query()
            ->where('company_id', $filters['company_id'])
            ->whereDate('period_end', '<=', $filters['end_date']->toDateString())
            ->latest('period_end')
            ->first();
    }
}
