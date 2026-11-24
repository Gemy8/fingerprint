<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficialHoliday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceCalendarService
{
    public function syncCurrentMonth(?int $companyId = null): int
    {
        $today = now();

        return $this->syncPeriod(
            $today->copy()->startOfMonth(),
            $today->copy()->startOfDay(),
            $companyId,
        );
    }

    public function syncPeriod(Carbon $startDate, Carbon $endDate, ?int $companyId = null): int
    {
        $created = 0;

        Employee::query()
            ->with(['shift', 'shifts'])
            ->where('status', true)
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->get()
            ->each(function (Employee $employee) use ($startDate, $endDate, &$created): void {
                $assignedShift = $employee->assignedShifts()->first() ?? $employee->shift;

                foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
                    $date = Carbon::instance($date);

                    if (Attendance::query()
                        ->where('employee_id', $employee->id)
                        ->whereDate('work_date', $date)
                        ->exists()) {
                        continue;
                    }

                    $isOfficialHoliday = $this->isOfficialHoliday($employee->company_id, $date);
                    $isWorkDay = $this->isScheduledWorkDay($employee, $date);

                    Attendance::create([
                        'employee_id' => $employee->id,
                        'company_id' => $employee->company_id,
                        'shift_id' => $assignedShift?->id,
                        'work_date' => $date->toDateString(),
                        'late_minutes' => 0,
                        'overtime_minutes' => 0,
                        'early_leave_minutes' => 0,
                        'is_overnight' => $assignedShift && $assignedShift->end_time < $assignedShift->start_time,
                        'status' => $isOfficialHoliday ? 'holiday' : ($isWorkDay ? 'absent' : 'off_day'),
                        'source' => 'manual',
                        'attendance_type' => 'normal',
                        'notes' => $isOfficialHoliday
                            ? 'يوم عطلة رسمية'
                            : ($isWorkDay ? 'تم إنشاؤه تلقائيًا لعدم وجود بصمة' : 'راحة وردية'),
                    ]);

                    $created++;
                }
            });

        return $created;
    }

    private function isScheduledWorkDay(Employee $employee, Carbon $date): bool
    {
        $workingDays = $employee->assignedShifts()
            ->flatMap(fn ($shift) => $shift->working_days ?? [])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($workingDays)) {
            $workingDays = $employee->shift?->working_days ?: [
                'saturday',
                'sunday',
                'monday',
                'tuesday',
                'wednesday',
                'thursday',
                'friday',
            ];
        }

        return in_array(strtolower($date->englishDayOfWeek), $workingDays, true);
    }

    private function isOfficialHoliday(int $companyId, Carbon $date): bool
    {
        return OfficialHoliday::query()
            ->where('company_id', $companyId)
            ->whereDate('holiday_date', $date->toDateString())
            ->exists();
    }
}
