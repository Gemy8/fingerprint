<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\OfficialHoliday;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceDailyReportService
{
    public function rows(array $filters): Collection
    {
        $companyId = (int) ($filters['company_id'] ?? 0);

        if ($companyId <= 0) {
            return collect();
        }

        $departmentId = (int) ($filters['department_id'] ?? 0);
        $shiftId = (int) ($filters['shift_id'] ?? 0);
        $status = trim((string) ($filters['status'] ?? ''));
        $exceptionsOnly = (bool) ($filters['exceptions_only'] ?? false);
        $employeeQuery = mb_strtolower(trim((string) ($filters['employee_query'] ?? '')));
        $reportType = (string) ($filters['report_type'] ?? 'daily');
        $workDate = Carbon::parse($filters['work_date'] ?? now()->toDateString());
        $periodStart = Carbon::parse($filters['period_start'] ?? $workDate->toDateString());
        $periodEnd = Carbon::parse($filters['period_end'] ?? $workDate->toDateString());

        if ($periodEnd->lessThan($periodStart)) {
            [$periodStart, $periodEnd] = [$periodEnd, $periodStart];
        }

        $holidayDates = $this->officialHolidayDates($companyId, $reportType, $workDate, $periodStart, $periodEnd);

        $rows = Attendance::query()
            ->with(['employee.department', 'employee.shift', 'employee.shifts', 'shift', 'overtimeApprover'])
            ->where('company_id', $companyId)
            ->when($departmentId > 0, fn ($builder) => $builder->whereHas('employee', fn ($employeeBuilder) => $employeeBuilder->where('department_id', $departmentId)))
            ->when($shiftId > 0, function ($builder) use ($shiftId) {
                $builder->where(function ($subQuery) use ($shiftId): void {
                    $subQuery->where('shift_id', $shiftId)
                        ->orWhereHas('employee.shifts', fn ($employeeShiftQuery) => $employeeShiftQuery->where('shifts.id', $shiftId));
                });
            })
            ->when($reportType === 'range', fn ($builder) => $builder->whereBetween('work_date', [$periodStart->toDateString(), $periodEnd->toDateString()]))
            ->when($reportType !== 'range', fn ($builder) => $builder->whereBetween('work_date', [$workDate->toDateString(), $workDate->toDateString()]))
            ->orderBy('work_date')
            ->orderBy('employee_id')
            ->get()
            ->map(function (Attendance $attendance) use ($holidayDates): Attendance {
                $date = $attendance->work_date?->toDateString();

                if ($date && $holidayDates->contains($date)) {
                    $attendance->setAttribute('status', 'holiday');
                    $attendance->setAttribute('late_minutes', 0);
                    $attendance->setAttribute('early_leave_minutes', 0);

                    if (blank($attendance->notes)) {
                        $attendance->setAttribute('notes', 'يوم عطلة رسمية');
                    }
                }

                return $attendance;
            })
            ->filter(function (Attendance $attendance) use ($status, $exceptionsOnly, $employeeQuery): bool {
                if ($status === 'late') {
                    if (! ((int) $attendance->late_minutes > 0)) {
                        return false;
                    }
                } elseif ($status !== '' && (string) $attendance->status !== $status) {
                    return false;
                }

                if ($exceptionsOnly && ! $this->isException($attendance)) {
                    return false;
                }

                if ($employeeQuery === '') {
                    return true;
                }

                $employee = $attendance->employee;

                if (! $employee) {
                    return false;
                }

                foreach ([
                    mb_strtolower((string) $employee->name),
                    mb_strtolower((string) $employee->employee_code),
                    mb_strtolower((string) $employee->biometric_code),
                ] as $haystack) {
                    if ($haystack !== '' && str_contains($haystack, $employeeQuery)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        return $rows;
    }

    public function summary(Collection $rows): array
    {
        return [
            'count' => $rows->count(),
            'present' => $rows->where('status', 'present')->count(),
            'late' => $rows->filter(fn (Attendance $attendance) => (int) $attendance->late_minutes > 0)->count(),
            'absent' => $rows->filter(fn (Attendance $attendance) => in_array($attendance->status, ['absent', 'missing_check_in', 'missing_check_out'], true))->count(),
            'wrong_shift' => $rows->where('status', 'wrong_shift')->count(),
            'overtime' => $rows->filter(fn (Attendance $attendance) => (int) $attendance->overtime_minutes > 0)->count(),
            'approved_overtime' => $rows->filter(fn (Attendance $attendance) => ! is_null($attendance->overtime_approved_at))->count(),
            'late_minutes_total' => (int) $rows->sum('late_minutes'),
            'overtime_minutes_total' => (int) $rows->sum('overtime_minutes'),
        ];
    }

    public function isException(Attendance $attendance): bool
    {
        return in_array($attendance->status, ['absent', 'late', 'wrong_shift', 'rejected_leave', 'missing_check_in', 'missing_check_out'], true)
            || (int) $attendance->late_minutes > 0
            || (int) $attendance->early_leave_minutes > 0
            || (int) $attendance->overtime_minutes > 0
            || is_null($attendance->check_in_time)
            || is_null($attendance->check_out_time);
    }

    /**
     * Status label for a row: adds the missing punch next to late / early leave.
     */
    public function rowStatusLabel(Attendance $attendance): string
    {
        $status = (string) $attendance->status;

        if (in_array($status, ['holiday', 'leave', 'rejected_leave', 'off_day', 'absent', 'wrong_shift'], true)) {
            return $this->statusLabel($status);
        }

        $parts = [];

        if ((int) $attendance->late_minutes > 0) {
            $parts[] = 'متأخر';
        }

        if ((int) $attendance->early_leave_minutes > 0) {
            $parts[] = 'خروج مبكر';
        }

        if ($status === 'missing_check_in' || is_null($attendance->check_in_time)) {
            $parts[] = 'لا توجد بصمة دخول';
        } elseif ($status === 'missing_check_out' || is_null($attendance->check_out_time)) {
            $parts[] = 'لا توجد بصمة خروج';
        }

        return $parts === [] ? $this->statusLabel($status) : implode(' + ', $parts);
    }

    /**
     * Minutes as HH:MM (e.g. 00:45, 01:30). Returns "-" when there is no value.
     */
    public function formatMinutes(mixed $minutes): string
    {
        $minutes = (int) $minutes;

        if ($minutes <= 0) {
            return '-';
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Fingerprint code of the employee (falls back to the employee code when empty).
     */
    public function fingerprintCode(Attendance $attendance): string
    {
        $employee = $attendance->employee;
        $code = trim((string) ($employee?->biometric_code ?? ''));

        if ($code === '') {
            $code = trim((string) ($employee?->employee_code ?? ''));
        }

        return $code === '' ? '-' : $code;
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'present' => 'حاضر',
            'late' => 'متأخر',
            'absent' => 'غائب',
            'missing_check_in' => 'لا توجد بصمة دخول',
            'missing_check_out' => 'لا توجد بصمة خروج',
            'overtime' => 'إضافي',
            'wrong_shift' => 'وردية غير مطابقة',
            'leave' => 'إجازة',
            'rejected_leave' => 'إجازة مرفوضة',
            'off_day' => 'راحة',
            'holiday' => 'إجازة رسمية',
            default => $status,
        };
    }

    public function periodLabel(array $filters): string
    {
        $reportType = (string) ($filters['report_type'] ?? 'daily');

        if ($reportType === 'range') {
            $periodStart = Carbon::parse($filters['period_start'] ?? now()->toDateString())->format('Y-m-d');
            $periodEnd = Carbon::parse($filters['period_end'] ?? now()->toDateString())->format('Y-m-d');

            return $periodStart . ' إلى ' . $periodEnd;
        }

        return Carbon::parse($filters['work_date'] ?? now()->toDateString())->format('Y-m-d');
    }

    /**
     * @return Collection<int, string>
     */
    private function officialHolidayDates(int $companyId, string $reportType, Carbon $workDate, Carbon $periodStart, Carbon $periodEnd): Collection
    {
        $query = OfficialHoliday::query()
            ->where('company_id', $companyId);

        if ($reportType === 'range') {
            $query->where('holiday_date', '>=', $periodStart->toDateString())
                ->where('holiday_date', '<=', $periodEnd->toDateString());
        } else {
            $query->where('holiday_date', $workDate->toDateString());
        }

        return $query
            ->pluck('holiday_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->values();
    }
}


