<?php

namespace App\Services;

use App\Exceptions\PayrollRunLockedException;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\EmployeeLoan;
use App\Models\Employee;
use App\Models\OfficialHoliday;
use App\Models\LeaveRequest;
use App\Models\LoanDeduction;
use App\Models\PayrollAdjustment;
use App\Models\PayrollSetting;
use App\Models\PayrollRun;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function calculate(Company $company, Carbon $startDate, Carbon $endDate): PayrollRun
    {
        $period = $startDate->format('Y-m-d') . '_' . $endDate->format('Y-m-d');

        $existingRun = PayrollRun::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('period', $period)
            ->first();

        if ($existingRun && $existingRun->status !== 'draft') {
            throw new PayrollRunLockedException($period);
        }

        return DB::transaction(function () use ($company, $startDate, $endDate, $period): PayrollRun {
            $run = PayrollRun::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'period' => $period,
                ],
                [
                    'period_start' => $startDate,
                    'period_end' => $endDate,
                    'status' => 'draft',
                    'gross_total' => 0,
                    'deductions_total' => 0,
                    'net_total' => 0,
                ],
            );

            $run->items()->delete();
            LoanDeduction::query()->where('payroll_run_id', $run->id)->delete();

            $totals = [
                'gross' => 0,
                'deductions' => 0,
                'net' => 0,
            ];

            $settings = PayrollSetting::forCompany($company);

            Employee::query()
                ->with(['shift', 'shifts'])
                ->where('company_id', $company->id)
                ->where('status', true)
                ->orderBy('employee_code')
                ->get()
                ->each(function (Employee $employee) use ($run, $startDate, $endDate, $settings, &$totals): void {
                    $calculation = $this->calculateEmployee($employee, $startDate, $endDate, $settings, $run);
                    $run->items()->create($calculation['item']);
                    foreach ($calculation['loan_rows'] as $row) {
                        LoanDeduction::create([
                            'employee_loan_id' => $row['loan_id'],
                            'payroll_run_id' => $run->id,
                            'amount' => $row['amount'],
                            'installment_number' => $row['installment_number'],
                        ]);
                    }

                    $item = $calculation['item'];
                    $totals['gross'] += $item['base_salary'] + $item['bonus'] + $item['overtime_pay'];
                    $totals['deductions'] += $item['delay_deduction'] + $item['early_leave_deduction'] + $item['absence_deduction'] + $item['insurance_deduction'] + $item['admin_deduction'] + $item['cl_deduction'] + $item['loan_deduction'];
                    $totals['net'] += $item['net_salary'];
                });

            $run->update([
                'gross_total' => round($totals['gross'], 2),
                'deductions_total' => round($totals['deductions'], 2),
                'net_total' => round($totals['net'], 2),
            ]);

            return $run->refresh()->load(['company', 'items.employee.shift', 'items.employee.shifts']);
        });
    }

    public function calculateEmployee(Employee $employee, Carbon $startDate, Carbon $endDate, ?PayrollSetting $settings = null, ?PayrollRun $run = null): array
    {
        $settings ??= PayrollSetting::forCompany($employee->company_id);
        $assignedShifts = $employee->assignedShifts();
        $shift = $assignedShifts->first() ?? $employee->shift;
        $attendances = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get()
            ->keyBy(fn (Attendance $attendance) => $attendance->work_date->toDateString());

        $workDays = $this->scheduledWorkDates(
            $assignedShifts->flatMap(fn ($shift) => $shift->working_days ?? [])->unique()->values()->all(),
            $startDate,
            $endDate
        );
        $approvedPaidLeaves = $this->approvedPaidLeaves($employee, $startDate, $endDate);
        $officialHolidayDates = $this->officialHolidayDates($employee->company_id, $startDate, $endDate);
        $paidLeaveDates = $approvedPaidLeaves
            ->filter(fn (LeaveRequest $leave): bool => $leave->leave_type !== 'permission')
            ->flatMap(function (LeaveRequest $leave) use ($workDays): array {
                return collect(CarbonPeriod::create($leave->start_date, $leave->end_date))
                    ->filter(fn (Carbon $date): bool => $workDays->contains(fn (Carbon $workDay): bool => $workDay->isSameDay($date)))
                    ->map(fn (Carbon $date): string => $date->toDateString())
                    ->all();
            })
            ->unique();

        $unpaidLeaveDates = $this->approvedUnpaidLeaveDates($employee, $startDate, $endDate, $workDays);

        $absenceDays = $workDays
            ->filter(function (Carbon $date) use ($attendances, $unpaidLeaveDates): bool {
                $attendance = $attendances->get($date->toDateString());

                if ($attendance && $attendance->status === 'leave') {
                    // Approved leave: paid leave is rejected below, unpaid leave costs a day.
                    return $unpaidLeaveDates->contains($date->toDateString());
                }

                return ! $attendance || in_array($attendance->status, ['absent', 'rejected_leave', 'missing_check_in', 'missing_check_out'], true);
            })
            ->reject(fn (Carbon $date): bool => $officialHolidayDates->contains($date->toDateString()))
            ->reject(fn (Carbon $date): bool => $paidLeaveDates->contains($date->toDateString()))
            ->count();

        $permissionMinutesByDate = $this->approvedPermissionMinutesByDate($approvedPaidLeaves);
        $delayMinutes = 0;
        $earlyLeaveMinutes = 0;
        foreach ($attendances as $dateKey => $attendance) {
            $covered = (int) ($permissionMinutesByDate[$dateKey] ?? 0);
            $late = (int) $attendance->late_minutes;
            $early = (int) $attendance->early_leave_minutes;
            $coveredLate = min($late, $covered);
            $coveredEarly = min($early, $covered - $coveredLate);
            $delayMinutes += $late - $coveredLate;
            $earlyLeaveMinutes += $early - $coveredEarly;
        }
        $overtimeMinutes = (int) $attendances
            ->filter(fn (Attendance $attendance): bool => (bool) $attendance->overtime_approved_at)
            ->sum(fn (Attendance $attendance): int => (int) ($attendance->overtime_minutes ?? 0));
        $overtimeHours = $this->roundOvertimeHours(
            $overtimeMinutes / 60,
            $settings->ot_rounding,
        );

        $baseSalary = (float) ($employee->salary ?? 0);
        $workDaysPerMonth = max(1, (int) $settings->work_days_per_month);
        $netShiftHours = $this->shiftNetHours($shift);
        $dailyRate = $workDaysPerMonth > 0 ? $baseSalary / $workDaysPerMonth : 0;
        $hourlyRate = $netShiftHours > 0 ? $baseSalary / ($workDaysPerMonth * $netShiftHours) : 0;
        $otRate = (float) $employee->overtime_hour_rate > 0 ? (float) $employee->overtime_hour_rate : (float) $hourlyRate;

        $adjustments = $this->employeeAdjustments($employee, $startDate, $endDate);
        $bonus = (float) ($employee->monthly_bonus ?? 0) + (float) $adjustments['monthly_bonus'];
        $paidBonusTotal = (float) $adjustments['paid_bonus_total'];
        $overtimePay = $overtimeHours * $otRate;
        $delayDeduction = $this->delayDeduction($delayMinutes, $hourlyRate, $settings);
        $earlyLeaveDeduction = $this->earlyLeaveDeduction($earlyLeaveMinutes, $hourlyRate, $settings);
        $absenceDeduction = $absenceDays * $dailyRate;
        $insurance = (float) ($employee->insurance_deduction ?? 0);
        $admin = (float) ($employee->admin_deduction ?? 0) + (float) $adjustments['admin_deduction'];
        $cl = (float) ($employee->cl_deduction ?? 0) + (float) $adjustments['cl_deduction'];
        [$loan, $loanRows] = $this->loanDeductionForPeriod($employee, $endDate, $run);
        $net = $baseSalary + $bonus + $overtimePay - $delayDeduction - $earlyLeaveDeduction - $absenceDeduction - $insurance - $admin - $cl - $loan;

        return [
            'loan_rows' => $loanRows,
            'item' => [
            'employee_id' => $employee->id,
            'base_salary' => round($baseSalary, 2),
            'bonus' => round($bonus, 2),
            'paid_bonus_total' => round($paidBonusTotal, 2),
            'overtime_pay' => round($overtimePay, 2),
            'delay_deduction' => round($delayDeduction, 2),
            'early_leave_deduction' => round($earlyLeaveDeduction, 2),
            'absence_deduction' => round($absenceDeduction, 2),
            'insurance_deduction' => round($insurance, 2),
            'admin_deduction' => round($admin, 2),
            'cl_deduction' => round($cl, 2),
            'loan_deduction' => round($loan, 2),
            'absence_days' => $absenceDays,
            'delay_minutes' => $delayMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_hours' => round($overtimeHours, 2),
            'net_salary' => round($net, 2),
            ],
        ];
    }

    public function shiftNetHours($shift): float
    {
        if (! $shift?->start_time || ! $shift?->end_time) {
            return 8;
        }

        $start = Carbon::parse($shift->start_time);
        $end = Carbon::parse($shift->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return max(1, ($start->diffInMinutes($end) - (int) ($shift->break_time ?? 0)) / 60);
    }

    private function scheduledWorkDates(?array $workingDays, Carbon $startDate, Carbon $endDate): Collection
    {
        $workingDays = $workingDays ?: ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

        return collect(CarbonPeriod::create($startDate, $endDate))
            ->filter(fn (Carbon $date) => in_array(strtolower($date->englishDayOfWeek), $workingDays, true))
            ->values();
    }

    private function roundOvertimeHours(float $hours, string $policy): float
    {
        $hours = max(0, $hours);

        return match ($policy) {
            'none' => 0,
            'round' => round($hours * 4) / 4,
            'exact' => round($hours, 2),
            default => floor($hours),
        };
    }

    private function delayDeduction(int $delayMinutes, float $hourlyRate, PayrollSetting $settings): float
    {
        if ($delayMinutes <= 0) {
            return 0;
        }

        return match ($settings->delay_policy) {
            'hour_block' => ceil($delayMinutes / 60) * $hourlyRate,
            'multiplier' => ($delayMinutes / 60) * $hourlyRate * (float) $settings->delay_multiplier,
            default => ($delayMinutes / 60) * $hourlyRate,
        };
    }

    private function earlyLeaveDeduction(int $earlyLeaveMinutes, float $hourlyRate, PayrollSetting $settings): float
    {
        if ($earlyLeaveMinutes <= 0 || ! $settings->early_leave_enabled) {
            return 0;
        }

        return ($earlyLeaveMinutes / 60) * $hourlyRate * (float) $settings->early_leave_multiplier;
    }

    /**
     * Dates covered by an approved UNPAID full-day leave (not a permission). Such days stay deducted as absence.
     */
    private function approvedUnpaidLeaveDates(Employee $employee, Carbon $startDate, Carbon $endDate, Collection $workDays): Collection
    {
        return LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('is_paid', false)
            ->where('leave_type', '!=', 'permission')
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->get()
            ->flatMap(fn (LeaveRequest $leave): array => $leave->coveredDates()->all())
            ->unique()
            ->values();
    }

    private function approvedPaidLeaves(Employee $employee, Carbon $startDate, Carbon $endDate): Collection
    {
        return LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('is_paid', true)
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->get();
    }

    /**
     * Minutes covered by approved paid permissions (إذن), keyed by Y-m-d.
     */
    private function approvedPermissionMinutesByDate(Collection $approvedPaidLeaves): array
    {
        $result = [];

        foreach ($approvedPaidLeaves->filter(fn (LeaveRequest $leave): bool => $leave->leave_type === 'permission') as $leave) {
            $minutes = (int) $leave->minutes_count;

            if ($minutes <= 0 && $leave->start_time && $leave->end_time) {
                $minutes = max(0, Carbon::parse($leave->start_time)->diffInMinutes(Carbon::parse($leave->end_time), false));
            }

            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $date) {
                $key = $date->toDateString();
                $result[$key] = ($result[$key] ?? 0) + $minutes;
            }
        }

        return $result;
    }

    private function officialHolidayDates(int $companyId, Carbon $startDate, Carbon $endDate): Collection
    {
        return OfficialHoliday::query()
            ->where('company_id', $companyId)
            ->whereDate('holiday_date', '>=', $startDate->toDateString())
            ->whereDate('holiday_date', '<=', $endDate->toDateString())
            ->pluck('holiday_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->values();
    }

    private function employeeAdjustments(Employee $employee, Carbon $startDate, Carbon $endDate): array
    {
        $rows = PayrollAdjustment::query()
            ->where('employee_id', $employee->id)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $endDate->toDateString())
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $startDate->toDateString());
            })
            ->get();

        return [
            'monthly_bonus' => (float) $rows->where('type', 'monthly_bonus')->where('is_paid_bonus', false)->sum('amount'),
            'paid_bonus_total' => (float) $rows->where('type', 'monthly_bonus')->where('is_paid_bonus', true)->sum('amount'),
            'admin_deduction' => (float) $rows->where('type', 'admin_deduction')->sum('amount'),
            'cl_deduction' => (float) $rows->where('type', 'cl_deduction')->sum('amount'),
        ];
    }

    private function loanDeductionForPeriod(Employee $employee, Carbon $periodEnd, ?PayrollRun $run): array
    {
        $total = 0.0;
        $rows = [];

        $loans = EmployeeLoan::query()
            ->where('employee_id', $employee->id)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->get();

        foreach ($loans as $loan) {
            $eligibleMonths = max(0, $loan->start_date->copy()->startOfMonth()->diffInMonths($periodEnd->copy()->startOfMonth()) + 1);
            $maxInstallments = min((int) $loan->installment_months, $eligibleMonths);
            // Only installments of approved/paid payrolls count as really deducted.
            // Installments sitting in a draft (or a reopened) payroll are recreated on every recalculation.
            $committed = LoanDeduction::query()
                ->join('payroll_runs', 'payroll_runs.id', '=', 'loan_deductions.payroll_run_id')
                ->where('loan_deductions.employee_loan_id', $loan->id)
                ->whereIn('payroll_runs.status', PayrollRun::COMMITTED_STATUSES)
                ->when($run, fn ($q) => $q->where('loan_deductions.payroll_run_id', '!=', $run->id))
                ->selectRaw('count(*) as cnt, coalesce(sum(loan_deductions.amount), 0) as total')
                ->first();
            $deductedCount = (int) ($committed->cnt ?? 0);
            $remaining = round((float) $loan->amount - (float) ($committed->total ?? 0), 2);

            if ($deductedCount >= $maxInstallments || $remaining <= 0) {
                continue;
            }

            $nextInstallmentNo = $deductedCount + 1;
            // The last installment never exceeds what is still owed.
            $amount = min((float) $loan->monthly_installment, $remaining);
            $total += $amount;
            $rows[] = [
                'loan_id' => $loan->id,
                'amount' => round($amount, 2),
                'installment_number' => $nextInstallmentNo,
            ];
        }

        // Backward compatibility with old fixed fields.
        if ($total <= 0) {
            $total = max(0, min((float) ($employee->loan_balance ?? 0), (float) ($employee->loan_installment ?? 0)));
        }

        return [round($total, 2), $rows];
    }
}
