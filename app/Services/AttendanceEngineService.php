<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\FingerprintLog;
use App\Models\LeaveRequest;
use App\Models\OfficialHoliday;
use App\Models\PayrollSetting;
use App\Models\Shift;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceEngineService
{
    public function processDaily($date, int $companyId): void
    {
        $settings = PayrollSetting::forCompany($companyId);
        $dayStart = Carbon::parse($date)->startOfDay();
        $cutoffMinutes = $this->overnightCutoffMinutes($companyId);
        $dayEnd = $dayStart->copy()->addDay()->startOfDay()->addMinutes($cutoffMinutes);
        $currentDayEnd = $dayStart->copy()->endOfDay();
        $workDate = Carbon::parse($date);
        $isOfficialHoliday = $this->isOfficialHoliday($companyId, $workDate);

        FingerprintLog::query()
            ->whereBetween('punch_time', [$dayStart, $dayEnd])
            ->where('company_id', $companyId)
            ->orderBy('punch_time')
            ->get()
            ->groupBy(fn (FingerprintLog $log) => $log->punch_code ?: $log->user_id)
            ->each(function ($userLogs, $punchCode) use ($date, $companyId, $settings, $dayStart, $dayEnd, $currentDayEnd, $isOfficialHoliday, $cutoffMinutes): void {
                $userLogs = $this->collapseDuplicatePunches($userLogs);

                $employee = Employee::query()
                    ->where('company_id', $companyId)
                    ->where(function ($query) use ($punchCode) {
                        $query->where('biometric_code', $punchCode)
                            ->orWhere('employee_code', $punchCode);
                    })
                    ->first();

                if (! $employee) {
                    return;
                }

                $logs = $userLogs->sortBy('punch_time')->values();

                // A punch that already closed yesterday's (overnight) attendance must not start a new day.
                $previousDayDate = Carbon::parse($date)->subDay();
                $previousDay = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $previousDayDate->toDateString())
                    ->first();

                // Overnight shifts: an early-morning punch can be yesterday's check-out, even
                // when yesterday's row was saved before this punch arrived. The window and the
                // expected check-out both come from the shift's own start/end times.
                $previousShift = ($previousDay && $previousDay->shift_id)
                    ? Shift::find($previousDay->shift_id)
                    : null;
                $previousShift = $previousShift ?? $this->scheduledShiftForDate($employee, $previousDayDate);
                $previousIsOvernight = $previousShift
                    && $previousShift->start_time
                    && $previousShift->end_time
                    && $previousShift->end_time < $previousShift->start_time;
                $consumedOvernightOut = null;

                if ($previousIsOvernight && $previousDay) {
                    $overnightBoundary = $this->overnightBoundaryMinutes($previousShift);
                    $expectedOut = $this->shiftEndAt(
                        Carbon::parse($previousDayDate->toDateString().' '.$previousShift->start_time),
                        $previousShift
                    );

                    $consumedOvernightOut = $logs
                        ->filter(fn (FingerprintLog $log): bool => Carbon::parse($log->punch_time)->greaterThan($dayStart)
                            && Carbon::parse($log->punch_time)->lessThanOrEqualTo($dayStart->copy()->addMinutes($overnightBoundary)))
                        ->sortBy(fn (FingerprintLog $log) => abs($expectedOut->diffInMinutes(Carbon::parse($log->punch_time), false)))
                        ->first();
                } elseif ($previousDay && $previousShift && $previousShift->start_time && $previousShift->end_time
                    && $previousDay->check_in_time && ! $previousDay->check_out_time) {
                    // Shift is not defined as overnight, but the employee stayed past midnight (overtime).
                    // A punch shortly after midnight is yesterday's check-out when it falls within a
                    // sensible window after that shift's end and is closer to that end than to any
                    // shift start of today. Everything comes from the shift definitions.
                    $expectedOut = $this->shiftEndAt(
                        Carbon::parse($previousDayDate->toDateString().' '.$previousShift->start_time),
                        $previousShift
                    );
                    $windowMinutes = max(0, (int) config('hr.late_checkout_window_minutes', 360));
                    $windowEnd = $expectedOut->copy()->addMinutes($windowMinutes);
                    $todayStarts = Shift::query()
                        ->where('company_id', $companyId)
                        ->where('status', true)
                        ->get()
                        ->filter(fn (Shift $shift): bool => (bool) $shift->start_time)
                        ->map(fn (Shift $shift): Carbon => Carbon::parse($dayStart->toDateString().' '.$shift->start_time));

                    $consumedOvernightOut = $logs
                        ->filter(function (FingerprintLog $log) use ($dayStart, $expectedOut, $windowEnd, $todayStarts): bool {
                            $punch = Carbon::parse($log->punch_time);

                            if (! $punch->greaterThan($dayStart) || ! $punch->greaterThan($expectedOut) || ! $punch->lessThanOrEqualTo($windowEnd)) {
                                return false;
                            }

                            $distanceToEnd = abs($expectedOut->diffInMinutes($punch, false));
                            $distanceToStart = $todayStarts
                                ->map(fn (Carbon $start): int => abs($start->diffInMinutes($punch, false)))
                                ->min();

                            return $distanceToStart === null || $distanceToEnd < $distanceToStart;
                        })
                        ->sortBy(fn (FingerprintLog $log) => abs($expectedOut->diffInMinutes(Carbon::parse($log->punch_time), false)))
                        ->first();
                }

                if ($consumedOvernightOut) {
                    if ($previousDay->check_in_time && ! $previousDay->check_out_time) {
                        // Yesterday was processed before this punch arrived: complete it now.
                        $this->backfillOvernightCheckOut($previousDay, Carbon::parse($consumedOvernightOut->punch_time), $previousShift, $settings);
                    }

                    $logs = $logs->reject(fn (FingerprintLog $log): bool => $log->id === $consumedOvernightOut->id)->values();

                    if ($logs->isEmpty()) {
                        return;
                    }
                } elseif ($previousDay?->check_out_time) {
                    $consumed = Carbon::parse($previousDay->check_out_time);
                    $logs = $logs->reject(fn (FingerprintLog $log): bool => Carbon::parse($log->punch_time)->equalTo($consumed))->values();

                    if ($logs->isEmpty()) {
                        return;
                    }
                }
                $currentDayLogs = $logs->filter(
                    fn (FingerprintLog $log): bool => Carbon::parse($log->punch_time)->betweenIncluded($dayStart, $currentDayEnd)
                )->values();
                $nextDayEarlyLogs = $logs->filter(
                    fn (FingerprintLog $log): bool => Carbon::parse($log->punch_time)->greaterThan($currentDayEnd)
                        && Carbon::parse($log->punch_time)->lessThanOrEqualTo($dayEnd)
                )->values();

                if ($currentDayLogs->isEmpty() && $nextDayEarlyLogs->isEmpty()) {
                    return;
                }

                $inLogs = $currentDayLogs->filter(
                    fn (FingerprintLog $log): bool => $this->fingerprintType($log) === 'in'
                )->values();
                $outLogs = $currentDayLogs->filter(
                    fn (FingerprintLog $log): bool => $this->fingerprintType($log) === 'out'
                )->merge($nextDayEarlyLogs->filter(
                    fn (FingerprintLog $log): bool => $this->fingerprintType($log) === 'out'
                ))->values();

                // Devices that do not send in/out states (or send "0" for everything) give untyped punches.
                // Typed logic is used only when the day really has an explicit OUT punch.
                // Otherwise: first punch = check-in, last punch = check-out.
                $hasTypedPunches = $outLogs->isNotEmpty();

                if ($inLogs->isEmpty() && $currentDayLogs->isNotEmpty()) {
                    $firstCurrentPunch = Carbon::parse($currentDayLogs->first()->punch_time);
                    $previousAttendance = Attendance::query()
                        ->where('employee_id', $employee->id)
                        ->whereDate('work_date', Carbon::parse($date)->subDay()->toDateString())
                        ->first();

                    if ($firstCurrentPunch->lessThanOrEqualTo($dayStart->copy()->addMinutes($cutoffMinutes)) && $previousAttendance) {
                        return;
                    }
                }

                if ($inLogs->isEmpty() && $outLogs->isNotEmpty()) {
                    $checkOutTime = Carbon::parse($outLogs->last()->punch_time);

                    if ($checkOutTime->diffInMinutes($checkOutTime->copy()->startOfDay()) < $cutoffMinutes) {
                        return;
                    }

                    $shift = $this->resolveShiftFromCheckOutOnly($employee, $checkOutTime, $settings);
                    $referenceTime = $checkOutTime;
                    $isOffDay = $referenceTime ? ! $this->isEmployeeScheduledToWork($employee, $referenceTime) : false;
                    $workedMinutes = 0;
                    $lateMinutes = 0;
                    $earlyLeaveMinutes = 0;
                    $overtimeMinutes = 0;

                    // No check-in: lateness and worked hours are unknown, but early leave and overtime
                    // only need the check-out compared with the shift end.
                    if ($shift && ! $isOfficialHoliday && ! $isOffDay) {
                        [$earlyLeaveMinutes, $overtimeMinutes] = $this->checkOutOnlyEarlyAndOvertime($checkOutTime, $shift, $settings);
                    }

                    $status = $isOfficialHoliday ? 'holiday' : 'missing_check_in';

                    Attendance::updateOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'work_date' => $date,
                        ],
                        [
                            'company_id' => $companyId,
                            'shift_id' => $shift?->id,
                            'device_id' => $userLogs->first()->device_id,
                            'check_in_time' => null,
                            'check_out_time' => $checkOutTime,
                            'total_hours' => null,
                            'late_minutes' => 0,
                            'overtime_minutes' => $overtimeMinutes,
                            'early_leave_minutes' => $earlyLeaveMinutes,
                            'overtime_approved_by' => null,
                            'overtime_approved_at' => null,
                            'is_overnight' => $shift && $shift->end_time < $shift->start_time,
                            'status' => $status,
                            'source' => 'device',
                            'attendance_type' => 'normal',
                            'notes' => $isOfficialHoliday ? 'يوم عطلة رسمية' : 'لا توجد بصمة دخول',
                        ],
                    );

                    return;
                }

                $checkOutLog = $hasTypedPunches
                    ? $outLogs->last()
                    : ($currentDayLogs->count() > 1 ? $currentDayLogs->last() : null);

                // Untyped overnight shift: the check-out is the first punch after midnight (up to the cutoff).
                if (! $hasTypedPunches && $nextDayEarlyLogs->isNotEmpty() && $currentDayLogs->isNotEmpty()) {
                    $checkOutLog = $nextDayEarlyLogs->last();
                }
                $checkOutTime = $checkOutLog ? Carbon::parse($checkOutLog->punch_time) : null;

                $checkInCandidates = $inLogs->isNotEmpty()
                    ? $inLogs->values()
                    : $currentDayLogs->values();

                // Untyped punches: the last punch is the check-out, so it must never be a check-in candidate
                // (otherwise a 4pm leave punch gets matched to the evening shift and becomes the check-in).
                if (! $hasTypedPunches && $checkOutLog && $checkInCandidates->count() > 1) {
                    $withoutCheckOut = $checkInCandidates->reject(
                        fn (FingerprintLog $log): bool => $log->id === $checkOutLog->id
                    )->values();

                    if ($withoutCheckOut->isNotEmpty()) {
                        $checkInCandidates = $withoutCheckOut;
                    }
                }

                // Pick the most relevant IN for the shift (not simply the first punch of the day).
                $selectedCheckIn = null;
                foreach ($checkInCandidates as $candidate) {
                    $candidateTime = Carbon::parse($candidate->punch_time);

                    if ($checkOutTime && $candidateTime->greaterThan($checkOutTime)) {
                        continue;
                    }

                    if ($employee->assignedShifts()->isNotEmpty()) {
                        $match = $this->bestShiftMatch($employee, $candidateTime, $checkOutTime, $settings);
                        $score = $match['score'] ?? $this->entryScoreMinutes($candidateTime, $employee->shift, $settings);
                    } else {
                        $score = $this->entryScoreMinutes($candidateTime, $employee->shift, $settings);
                    }

                    $preferLaterWhenClose = $selectedCheckIn
                        && abs($score - $selectedCheckIn['score']) <= 5
                        && $candidateTime->greaterThan($selectedCheckIn['time']);

                    if (
                        ! $selectedCheckIn
                        || $score < $selectedCheckIn['score']
                        || ($score === $selectedCheckIn['score'] && $candidateTime->greaterThan($selectedCheckIn['time']))
                        || $preferLaterWhenClose
                    ) {
                        $selectedCheckIn = [
                            'time' => $candidateTime,
                            'score' => $score,
                        ];
                    }
                }

                $checkInTime = $selectedCheckIn['time'] ?? ($checkInCandidates->isNotEmpty() ? Carbon::parse($checkInCandidates->first()->punch_time) : null);

                if (! $checkInTime && ! $checkOutTime) {
                    return;
                }

                $punchesAfterCheckIn = $logs->filter(
                    fn (FingerprintLog $log): bool => $checkInTime
                        ? Carbon::parse($log->punch_time)->greaterThan($checkInTime)
                        : true
                )->values();

                if ($checkInTime) {
                    $typedOutsAfterCheckIn = $punchesAfterCheckIn->filter(
                        fn (FingerprintLog $log): bool => $this->fingerprintType($log) === 'out'
                    )->values();

                    if ($typedOutsAfterCheckIn->isNotEmpty()) {
                        $checkOutLog = $typedOutsAfterCheckIn->last();
                    } elseif (! $hasTypedPunches) {
                        // Untyped punches: same-day punches after the check-in, plus at most ONE punch
                        // after midnight: the first one after the shift end (nearest to it), never the last.
                        $sameDayAfterCheckIn = $punchesAfterCheckIn->filter(
                            fn (FingerprintLog $log): bool => Carbon::parse($log->punch_time)->lessThanOrEqualTo($currentDayEnd)
                        )->values();
                        $earlyCheckOutLog = $this->pickEarlyCheckOutLog($employee, $checkInTime, $nextDayEarlyLogs, $settings, $companyId);

                        $checkOutLog = $earlyCheckOutLog ?? ($sameDayAfterCheckIn->isNotEmpty() ? $sameDayAfterCheckIn->last() : null);
                    } else {
                        $checkOutLog = null;
                    }

                    $checkOutTime = $checkOutLog ? Carbon::parse($checkOutLog->punch_time) : null;
                }

                $isWrongShiftWhenAutoDetectOff = false;
                $referenceTime = $checkInTime ?? $checkOutTime;

                if ($checkInTime && ! $settings->auto_detect_shift && $employee->assignedShifts()->isNotEmpty()) {
                    $actualMatch = $this->bestShiftMatch($employee, $checkInTime, $checkOutTime, $settings);
                    $isWrongShiftWhenAutoDetectOff = ! $actualMatch
                        || ! in_array($actualMatch['shift']?->id, $employee->assignedShiftIds(), true);
                }

                $shift = $checkInTime
                    ? $this->resolveShift($employee, $checkInTime, $checkOutTime, $settings)
                    : $employee->shift;
                $isOffDay = $referenceTime ? ! $this->isEmployeeScheduledToWork($employee, $referenceTime) : false;
                $differentShift = false;
                if ($checkInTime && $shift && $employee->hasShiftSchedule()) {
                    $scheduledForDay = $employee->scheduledShiftForDate($checkInTime) ?? $employee->shift;
                    $differentShift = $scheduledForDay && $scheduledForDay->id !== $shift->id;
                }
                $workedMinutes = $this->calculateWorkedMinutes($checkInTime, $checkOutTime, $shift);
                $lateMinutes = 0;
                $earlyLeaveMinutes = 0;
                $overtimeMinutes = 0;
                $existing = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $date)
                    ->first();

                if ($isOfficialHoliday) {
                    $lateMinutes = 0;
                    $earlyLeaveMinutes = 0;
                    $overtimeMinutes = $workedMinutes;
                }

                // Lateness only needs the check-in, so it is counted even when the check-out punch is missing.
                if ($checkInTime && ! $checkOutTime && ! $isWrongShiftWhenAutoDetectOff && ! $isOfficialHoliday && ! $isOffDay) {
                    $lateMinutes = $this->calculateLateMinutes($checkInTime, $shift);
                }

                if ($checkInTime && $checkOutTime && ! $isWrongShiftWhenAutoDetectOff) {
                    if ($isOfficialHoliday || $isOffDay) {
                        $overtimeMinutes = $workedMinutes;
                    } else {
                        $lateMinutes = $this->calculateLateMinutes($checkInTime, $shift);
                        $earlyLeaveMinutes = $this->calculateEarlyLeaveMinutes($checkInTime, $checkOutTime, $shift, $settings);
                        $overtimeMinutes = $this->calculateOvertimeMinutes($checkInTime, $checkOutTime, $shift);
                    }
                }

                $isApprovedOvertime = $overtimeMinutes > 0 && (bool) $existing?->overtime_approved_at;
                $status = match (true) {
                    $isOfficialHoliday => 'holiday',
                    ! $checkInTime => 'missing_check_in',
                    ! $checkOutTime => 'missing_check_out',
                    $isWrongShiftWhenAutoDetectOff => 'absent',
                    $isOffDay => ($isApprovedOvertime ? 'overtime' : 'off_day'),
                    $lateMinutes > 0 => 'late',
                    $earlyLeaveMinutes > 0 => 'early_leave',
                    $overtimeMinutes > 0 && $isApprovedOvertime => 'overtime',
                    default => 'present',
                };

                Attendance::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'work_date' => $date,
                    ],
                    [
                        'company_id' => $companyId,
                        'shift_id' => $shift?->id,
                        'device_id' => $userLogs->first()->device_id,
                        'check_in_time' => $checkInTime,
                        'check_out_time' => $checkOutTime,
                        'total_hours' => $workedMinutes > 0 ? round($workedMinutes / 60, 2) : null,
                        'late_minutes' => $lateMinutes,
                        'overtime_minutes' => $overtimeMinutes,
                        'early_leave_minutes' => $earlyLeaveMinutes,
                        'overtime_approved_by' => $overtimeMinutes > 0 ? $existing?->overtime_approved_by : null,
                        'overtime_approved_at' => $overtimeMinutes > 0 ? $existing?->overtime_approved_at : null,
                        'is_overnight' => $shift && $shift->end_time < $shift->start_time,
                        'status' => $status,
                        'source' => 'device',
                        'attendance_type' => 'normal',
                        'notes' => match ($status) {
                            'holiday' => 'يوم عطلة رسمية',
                            'missing_check_in' => 'لا توجد بصمة دخول',
                            'missing_check_out' => 'لا توجد بصمة خروج',
                            'off_day' => 'يوم عطلة',
                            default => $differentShift
                                ? 'مختلفة'
                                : (str_starts_with((string) $existing?->notes, 'وردية مختلفة') || $existing?->notes === 'مختلفة' ? null : $existing?->notes),
                        },
                    ],
                );
            });

        Employee::query()
            ->where('company_id', $companyId)
            ->where('status', true)
            ->get()
            ->each(function (Employee $employee) use ($date, $companyId): void {
                $existingRow = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $date)
                    ->first();

                if ($existingRow) {
                    return;
                }

                $workDate = Carbon::parse($date);

                $shift = $this->scheduledShiftForDate($employee, $workDate);

                if ($this->isOfficialHoliday($companyId, $workDate)) {
                    Attendance::create([
                        'employee_id' => $employee->id,
                        'company_id' => $companyId,
                        'shift_id' => $shift?->id,
                        'work_date' => $date,
                        'late_minutes' => 0,
                        'overtime_minutes' => 0,
                        'early_leave_minutes' => 0,
                        'is_overnight' => (bool) ($shift && $shift->end_time < $shift->start_time),
                        'status' => 'holiday',
                        'source' => 'manual',
                        'attendance_type' => 'normal',
                        'notes' => 'يوم عطلة رسمية',
                    ]);

                    return;
                }

                if (! $this->isEmployeeScheduledToWork($employee, $workDate)) {
                    return;
                }

                $onLeave = $this->hasApprovedLeave($employee->id, $workDate);

                Attendance::create([
                    'employee_id' => $employee->id,
                    'company_id' => $companyId,
                    'shift_id' => $shift?->id,
                    'work_date' => $date,
                    'late_minutes' => 0,
                    'overtime_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'is_overnight' => (bool) ($shift && $shift->end_time < $shift->start_time),
                    'status' => $onLeave ? 'leave' : 'absent',
                    'source' => 'manual',
                    'attendance_type' => 'normal',
                    'notes' => $onLeave ? 'إجازة معتمدة' : 'غائب',
                ]);
            });
    }

    private array $cutoffCache = [];

    /** Minutes after midnight until which a punch still belongs to the previous work day. */
    private function overnightBoundaryMinutes($shift): int
    {
        $toMinutes = function ($time): int {
            $parts = explode(':', (string) $time);

            return ((int) ($parts[0] ?? 0)) * 60 + (int) ($parts[1] ?? 0);
        };

        $start = $toMinutes($shift->start_time);
        $end = $toMinutes($shift->end_time);
        $buffer = max(0, (int) config('hr.overnight_buffer_minutes', 120));

        // Never reach past the middle of the gap between shift end and the next start.
        return $end + (int) min($buffer, max(0, ($start - $end) / 2));
    }

    /**
     * Untyped punches: choose the after-midnight punch that closes the day. It is the first punch after the
     * shift end (nearest to it) inside the allowed window and closer to this shift's end than to any shift
     * start of the next day. For true overnight shifts it is the punch nearest to the shift end.
     */
    private function pickEarlyCheckOutLog(Employee $employee, Carbon $checkInTime, $earlyLogs, PayrollSetting $settings, int $companyId): ?FingerprintLog
    {
        if ($earlyLogs->isEmpty()) {
            return null;
        }

        $shift = $this->resolveShift($employee, $checkInTime, null, $settings);

        if (! $shift || ! $shift->start_time || ! $shift->end_time) {
            return null;
        }

        $isOvernight = $shift->end_time < $shift->start_time;
        $expectedEnd = $this->shiftEndAt($checkInTime, $shift);
        $nextDayStart = $checkInTime->copy()->startOfDay()->addDay();
        $windowEnd = $expectedEnd->copy()->addMinutes(max(0, (int) config('hr.late_checkout_window_minutes', 360)));

        $starts = Shift::query()
            ->where('company_id', $companyId)
            ->where('status', true)
            ->get()
            ->filter(fn (Shift $other): bool => (bool) $other->start_time)
            ->map(fn (Shift $other): Carbon => Carbon::parse($nextDayStart->toDateString().' '.$other->start_time));

        return $earlyLogs
            ->filter(function (FingerprintLog $log) use ($checkInTime, $expectedEnd, $windowEnd, $isOvernight, $starts): bool {
                $punch = Carbon::parse($log->punch_time);

                if (! $punch->greaterThan($checkInTime)) {
                    return false;
                }

                if ($isOvernight) {
                    return true;
                }

                if (! $punch->greaterThan($expectedEnd) || ! $punch->lessThanOrEqualTo($windowEnd)) {
                    return false;
                }

                $distanceToEnd = abs($expectedEnd->diffInMinutes($punch, false));
                $distanceToStart = $starts->map(fn (Carbon $start): int => abs($start->diffInMinutes($punch, false)))->min();

                return $distanceToStart === null || $distanceToEnd < $distanceToStart;
            })
            ->sortBy(fn (FingerprintLog $log) => abs($expectedEnd->diffInMinutes(Carbon::parse($log->punch_time), false)))
            ->first();
    }

    /** Complete a previous overnight day whose check-out punch only arrived in today's window. */
    private function backfillOvernightCheckOut(Attendance $attendance, Carbon $checkOutTime, Shift $shift, PayrollSetting $settings): void
    {
        $checkInTime = $attendance->check_in_time ? Carbon::parse($attendance->check_in_time) : null;
        $workedMinutes = $this->calculateWorkedMinutes($checkInTime, $checkOutTime, $shift);

        $updates = [
            'check_out_time' => $checkOutTime,
            'total_hours' => $workedMinutes > 0 ? round($workedMinutes / 60, 2) : null,
        ];

        if ($attendance->status === 'holiday') {
            $updates['early_leave_minutes'] = 0;
            $updates['overtime_minutes'] = $workedMinutes;
        } else {
            $earlyLeaveMinutes = $this->calculateEarlyLeaveMinutes($checkInTime, $checkOutTime, $shift, $settings);
            $overtimeMinutes = $this->calculateOvertimeMinutes($checkInTime, $checkOutTime, $shift);

            $updates['early_leave_minutes'] = $earlyLeaveMinutes;
            $updates['overtime_minutes'] = $overtimeMinutes;
            $updates['status'] = $earlyLeaveMinutes > 0
                ? 'early_leave'
                : ($overtimeMinutes > 0 && (bool) $attendance->overtime_approved_at ? 'overtime' : 'present');
        }

        if ($attendance->notes === 'لا توجد بصمة خروج') {
            $updates['notes'] = null;
        }

        $attendance->update($updates);
    }

    /** End of the "belongs to previous day" window, in minutes after midnight. Default 06:00 (old behaviour). */
    private function overnightCutoffMinutes(int $companyId): int
    {
        if (isset($this->cutoffCache[$companyId])) {
            return $this->cutoffCache[$companyId];
        }

        $cutoff = 360;

        Shift::query()
            ->where('company_id', $companyId)
            ->where('status', true)
            ->get()
            ->each(function (Shift $shift) use (&$cutoff): void {
                if ($shift->start_time && $shift->end_time && $shift->end_time < $shift->start_time) {
                    $cutoff = max($cutoff, $this->overnightBoundaryMinutes($shift));
                }
            });

        return $this->cutoffCache[$companyId] = min($cutoff, 12 * 60);
    }

    /** Two taps within a few minutes count as one punch. */
    private function collapseDuplicatePunches($logs)
    {
        $minGap = max(0, (int) config('hr.duplicate_punch_minutes', 5));
        $kept = collect();

        foreach ($logs->sortBy('punch_time')->values() as $log) {
            $last = $kept->last();

            if (
                $last
                && $this->fingerprintType($last) === $this->fingerprintType($log)
                && Carbon::parse($last->punch_time)->diffInMinutes(Carbon::parse($log->punch_time)) < $minGap
            ) {
                continue;
            }

            $kept->push($log);
        }

        return $kept;
    }

    private function hasApprovedLeave(int $employeeId, Carbon $date): bool
    {
        return LeaveRequest::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->where('leave_type', '!=', 'permission')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }

    /**
     * Re-evaluate the attendance rows of an employee after a leave request changed:
     * approved leave turns a "no punch" absence into leave, and a cancelled/rejected one turns it back.
     */
    public function refreshLeaveDays(int $employeeId, Carbon $from, Carbon $to): void
    {
        $employee = Employee::query()->withoutGlobalScopes()->find($employeeId);

        if (! $employee) {
            return;
        }

        $today = now()->startOfDay();

        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $date) {
            if ($date->greaterThan($today)) {
                break;
            }

            $row = Attendance::query()->withoutGlobalScopes()
                ->where('employee_id', $employeeId)
                ->whereDate('work_date', $date->toDateString())
                ->first();
            $onLeave = $this->hasApprovedLeave($employeeId, $date);

            if ($onLeave) {
                if ($row && $row->status === 'absent' && ! $row->check_in_time && ! $row->check_out_time) {
                    $row->update(['status' => 'leave', 'notes' => 'إجازة معتمدة']);
                } elseif (! $row && ! $this->isOfficialHoliday((int) $employee->company_id, $date) && $this->isEmployeeScheduledToWork($employee, $date)) {
                    $shift = $this->scheduledShiftForDate($employee, $date);
                    Attendance::create([
                        'employee_id' => $employee->id, 'company_id' => $employee->company_id, 'shift_id' => $shift?->id,
                        'work_date' => $date->toDateString(), 'late_minutes' => 0, 'overtime_minutes' => 0, 'early_leave_minutes' => 0,
                        'is_overnight' => (bool) ($shift && $shift->end_time < $shift->start_time),
                        'status' => 'leave', 'source' => 'manual', 'attendance_type' => 'normal', 'notes' => 'إجازة معتمدة',
                    ]);
                }
            } elseif ($row && $row->status === 'leave' && ! $row->check_in_time && ! $row->check_out_time) {
                $row->update(['status' => 'absent', 'notes' => 'غائب']);
            }
        }
    }

    private function calculateLateMinutes(Carbon $checkInTime, $shift): int
    {
        if (! $shift?->start_time) {
            return 0;
        }

        $shiftStart = $this->shiftStartAt($checkInTime, $shift);
        $graceMinutes = max(0, (int) ($shift->late_after ?? 0));
        $lateMinutes = $shiftStart->diffInMinutes($checkInTime, false);

        if ($lateMinutes <= $graceMinutes) {
            return 0;
        }

        return max(0, $lateMinutes);
    }

    private function calculateEarlyLeaveMinutes(?Carbon $checkInTime, ?Carbon $checkOutTime, $shift, PayrollSetting $settings): int
    {
        if (! $settings->early_leave_enabled || ! $checkInTime || ! $checkOutTime || ! $shift?->end_time) {
            return 0;
        }

        $shiftEnd = $this->shiftEndAt($checkInTime, $shift);

        if ($checkOutTime->greaterThanOrEqualTo($shiftEnd)) {
            return 0;
        }

        $graceMinutes = max(0, (int) ($settings->early_leave_grace_minutes ?? 0));
        $minutes = $checkOutTime->diffInMinutes($shiftEnd);

        return $minutes > $graceMinutes ? $minutes : 0;
    }

    /**
     * Early leave and overtime from the check-out alone (no check-in punch), against the shift end.
     * For overnight shifts the shift end nearest to the check-out is used.
     *
     * @return array{0:int,1:int} [earlyLeaveMinutes, overtimeMinutes]
     */
    private function checkOutOnlyEarlyAndOvertime(Carbon $checkOutTime, $shift, PayrollSetting $settings): array
    {
        if (! $shift?->end_time) {
            return [0, 0];
        }

        $shiftEnd = $this->shiftEndAt($checkOutTime, $shift);
        $previousEnd = $shiftEnd->copy()->subDay();

        if (abs($previousEnd->diffInMinutes($checkOutTime)) < abs($shiftEnd->diffInMinutes($checkOutTime))) {
            $shiftEnd = $previousEnd;
        }

        if ($checkOutTime->lessThan($shiftEnd)) {
            $earlyLeave = 0;

            if ($settings->early_leave_enabled) {
                $minutes = (int) abs($checkOutTime->diffInMinutes($shiftEnd));
                $graceMinutes = max(0, (int) ($settings->early_leave_grace_minutes ?? 0));
                $earlyLeave = $minutes > $graceMinutes ? $minutes : 0;
            }

            return [$earlyLeave, 0];
        }

        return [0, (int) abs($shiftEnd->diffInMinutes($checkOutTime))];
    }

    private function calculateOvertimeMinutes(?Carbon $checkInTime, ?Carbon $checkOutTime, $shift): int
    {
        if (! $checkInTime || ! $checkOutTime || ! $shift?->end_time) {
            return 0;
        }

        $shiftEnd = $this->shiftEndAt($checkInTime, $shift);

        if ($checkOutTime->lessThanOrEqualTo($shiftEnd)) {
            return 0;
        }

        return $shiftEnd->diffInMinutes($checkOutTime);
    }

    private function calculateWorkedMinutes(?Carbon $checkInTime, ?Carbon $checkOutTime, $shift): int
    {
        if (! $checkInTime || ! $checkOutTime) {
            return 0;
        }

        $normalizedCheckOut = $checkOutTime->copy();

        if ($normalizedCheckOut->lessThan($checkInTime)) {
            $normalizedCheckOut->addDay();
        }

        $minutes = $checkInTime->diffInMinutes($normalizedCheckOut);

        return max(0, $minutes - (int) ($shift?->break_time ?? 0));
    }

    private function resolveShift(Employee $employee, Carbon $checkInTime, ?Carbon $checkOutTime, PayrollSetting $settings)
    {
        if ($employee->hasShiftSchedule()) {
            $scheduledShift = $employee->scheduledShiftForDate($checkInTime) ?? $employee->shift;

            return $this->detectActualShiftWhenFarFromSchedule($employee, $checkInTime, $checkOutTime, $settings, $scheduledShift)
                ?? $scheduledShift;
        }

        $fallback = $employee->shift;
        $candidateShifts = $this->candidateShiftsForDetection($employee, $settings)
            ->filter(fn (Shift $shift): bool => $this->isScheduledWorkDay($shift, $checkInTime))
            ->values();

        if ($candidateShifts->isEmpty()) {
            return $fallback;
        }

        if (! $settings->auto_detect_shift) {
            $best = $this->bestShiftMatch($employee, $checkInTime, $checkOutTime, $settings, $candidateShifts);

            if ($best && $fallback && $fallback->start_time && $best['shift']->id !== $fallback->id
                && $this->entryScoreMinutes($checkInTime, $fallback, $this->preShiftPunchWindowMinutes($settings)) <= 120) {
                return $fallback;
            }

            return $best['shift'] ?? $fallback;
        }

        $best = $this->bestShiftMatch($employee, $checkInTime, $checkOutTime, $settings, $candidateShifts);

        // The assigned shift wins unless the punch is far from it (more than 2 hours)
        // and clearly closer to another shift.
        if ($best && $fallback && $fallback->start_time && $best['shift']->id !== $fallback->id) {
            $fallbackScore = $this->entryScoreMinutes($checkInTime, $fallback, $this->preShiftPunchWindowMinutes($settings));

            if ($fallbackScore <= 120 || $best['entry_score'] > max((int) $settings->auto_detect_tolerance, 60)) {
                return $fallback;
            }

            return $best['shift'];
        }

        if ($best) {
            $bestShiftStart = $this->shiftStartAt($checkInTime, $best['shift']);

            if ($checkInTime->lessThanOrEqualTo($bestShiftStart)) {
                return $best['shift'];
            }

            if ($best['entry_score'] <= (int) $settings->auto_detect_tolerance) {
                return $best['shift'];
            }
        }

        return $fallback;
    }

    /**
     * The employee has a dated schedule but punched far from the scheduled shift start:
     * try to find the shift he really worked. Returns null to keep the scheduled shift.
     */
    private function detectActualShiftWhenFarFromSchedule(Employee $employee, Carbon $checkInTime, ?Carbon $checkOutTime, PayrollSetting $settings, ?Shift $scheduledShift): ?Shift
    {
        if (! $scheduledShift || ! $scheduledShift->start_time) {
            return null;
        }

        $scheduledStart = $this->shiftStartAt($checkInTime, $scheduledShift);

        if (abs($scheduledStart->diffInMinutes($checkInTime, false)) <= 120) {
            return null;
        }

        $candidates = Shift::query()
            ->where('company_id', $employee->company_id)
            ->where('status', true)
            ->get()
            ->filter(fn (Shift $shift): bool => $shift->id !== $scheduledShift->id && (bool) $shift->start_time)
            ->values();

        if ($candidates->isEmpty()) {
            return null;
        }

        $onThatDay = $candidates
            ->filter(fn (Shift $shift): bool => $this->isScheduledWorkDay($shift, $checkInTime))
            ->values();

        if ($onThatDay->isNotEmpty()) {
            $candidates = $onThatDay;
        }

        $best = $this->bestShiftMatch($employee, $checkInTime, $checkOutTime, $settings, $candidates);

        if (! $best) {
            return null;
        }

        $tolerance = max((int) $settings->auto_detect_tolerance, 60);

        return $best['entry_score'] <= $tolerance ? $best['shift'] : null;
    }

    private function candidateShiftsForDetection(Employee $employee, ?PayrollSetting $settings = null)
    {
        $assignedShifts = $employee->assignedShifts();

        if ($settings?->auto_detect_shift ?? true) {
            if ($assignedShifts->count() > 1) {
                return $assignedShifts;
            }

            return Shift::query()
                ->where('company_id', $employee->company_id)
                ->where('status', true)
                ->get();
        }

        if ($assignedShifts->isNotEmpty()) {
            return $assignedShifts;
        }

        return Shift::query()
            ->where('company_id', $employee->company_id)
            ->where('status', true)
            ->get();
    }

    private function bestShiftMatch(Employee $employee, Carbon $checkInTime, ?Carbon $checkOutTime, ?PayrollSetting $settings = null, $candidateShifts = null): ?array
    {
        $best = null;
        $windowMinutes = $this->preShiftPunchWindowMinutes($settings);

        $shifts = $candidateShifts ?: $this->candidateShiftsForDetection($employee, $settings);

        if ($shifts->isEmpty()) {
            $shifts = Shift::query()
                ->where('company_id', $employee->company_id)
                ->where('status', true)
                ->get();
        }

        $shifts
            ->each(function (Shift $shift) use ($checkInTime, $checkOutTime, $windowMinutes, &$best): void {
                $entryScore = $this->entryScoreMinutes($checkInTime, $shift, $windowMinutes);
                $exitScore = 0;

                if ($checkOutTime && $shift->end_time) {
                    $expectedEnd = $this->shiftEndAt($checkInTime, $shift);

                    $actualCheckOut = $checkOutTime->copy();
                    if ($actualCheckOut->lessThan($checkInTime)) {
                        $actualCheckOut->addDay();
                    }

                    $exitScore = $expectedEnd->diffInMinutes($actualCheckOut);
                }

                // Prioritize matching check-in time, then use check-out time as a tie-breaker.
                $score = ($entryScore * 2) + $exitScore;

                if (! $best || $score < $best['score']) {
                    $best = [
                        'shift' => $shift,
                        'score' => $score,
                        'entry_score' => $entryScore,
                    ];
                }
            });

        return $best;
    }

    private function entryScoreMinutes(Carbon $checkInTime, $shift, int $preShiftWindowMinutes = 60): float
    {
        if (! $shift?->start_time) {
            return 999999;
        }

        $expectedStart = $this->shiftStartAt($checkInTime, $shift);
        if ($checkInTime->lessThan($expectedStart)) {
            $minutesBeforeStart = $checkInTime->diffInMinutes($expectedStart);

            if ($minutesBeforeStart <= $preShiftWindowMinutes) {
                return max(0, $minutesBeforeStart - 0.1);
            }

            return $minutesBeforeStart + 0.5;
        }

        if ($checkInTime->greaterThan($expectedStart)) {
            return $expectedStart->diffInMinutes($checkInTime) + 0.1;
        }

        return 0;
    }

    private function preShiftPunchWindowMinutes(?PayrollSetting $settings = null): int
    {
        return max(0, (int) ($settings?->pre_shift_punch_window_minutes ?? 60));
    }

    private function shiftStartAt(Carbon $referenceTime, $shift): Carbon
    {
        $shiftStart = Carbon::parse($referenceTime->toDateString().' '.$shift->start_time);

        if ($shift?->end_time && $shift->end_time < $shift->start_time) {
            $refMinutes = $referenceTime->hour * 60 + $referenceTime->minute;

            if ($refMinutes < $this->overnightBoundaryMinutes($shift)) {
                $shiftStart->subDay();
            }
        }

        return $shiftStart;
    }

    private function shiftEndAt(Carbon $referenceTime, $shift): Carbon
    {
        $shiftStart = $this->shiftStartAt($referenceTime, $shift);
        $shiftEnd = Carbon::parse($shiftStart->toDateString().' '.$shift->end_time);

        if ($shift?->start_time && $shift->end_time < $shift->start_time) {
            $shiftEnd->addDay();
        }

        return $shiftEnd;
    }

    private function isScheduledWorkDay($shift, Carbon $referenceTime): bool
    {
        $workingDays = $shift?->working_days ?: [
            'saturday',
            'sunday',
            'monday',
            'tuesday',
            'wednesday',
            'thursday',
        ];

        return in_array(strtolower($referenceTime->englishDayOfWeek), $workingDays, true);
    }

    private function fingerprintType(FingerprintLog $log): string
    {
        // Device in/out state is unreliable (wrong button pressed): treat every punch as untyped,
        // so first punch of the day = check-in and last punch = check-out.
        if (config('hr.ignore_device_punch_type', true)) {
            return 'in';
        }

        $type = strtolower(trim((string) ($log->type ?? '')));

        if (in_array($type, ['in', 'out'], true)) {
            return $type;
        }

        $rawData = is_array($log->raw_data ?? null) ? $log->raw_data : [];
        $state = strtolower(trim((string) (
            $rawData['state']
            ?? $rawData['State']
            ?? $rawData['status']
            ?? $rawData['type']
            ?? $rawData['direction']
            ?? ''
        )));
        $state = str_replace([' ', "\t", "\n", "\r"], '', $state);

        if (in_array($state, ['c/out', 'cout', 'out', 'o'], true) || str_contains($state, 'خروج')) {
            return 'out';
        }

        if (in_array($state, ['c/in', 'cin', 'in', 'i'], true) || str_contains($state, 'دخول')) {
            return 'in';
        }

        return 'in';
    }

    private function resolveShiftFromCheckOutOnly(Employee $employee, Carbon $checkOutTime, PayrollSetting $settings)
    {
        if ($employee->hasShiftSchedule()) {
            return $employee->scheduledShiftForDate($checkOutTime) ?? $employee->shift;
        }

        $candidateShifts = $this->candidateShiftsForDetection($employee, $settings)
            ->filter(fn (Shift $shift): bool => $this->isScheduledWorkDay($shift, $checkOutTime))
            ->values();

        if ($candidateShifts->isEmpty()) {
            return $employee->shift;
        }

        $best = null;
        $bestScore = null;

        foreach ($candidateShifts as $shift) {
            if (! $shift?->end_time) {
                continue;
            }

            $expectedEnd = $this->shiftEndAt($checkOutTime, $shift);
            $score = $expectedEnd->diffInMinutes($checkOutTime);

            if ($bestScore === null || $score < $bestScore) {
                $best = [
                    'shift' => $shift,
                    'score' => $score,
                ];
                $bestScore = $score;
            }
        }

        if (! $best) {
            return $employee->shift;
        }

        return $bestScore !== null && $bestScore <= 240
            ? $best['shift']
            : $employee->shift;
    }

    private function scheduledShiftForDate(Employee $employee, Carbon $date): ?Shift
    {
        if ($employee->hasShiftSchedule()) {
            return $employee->scheduledShiftForDate($date) ?? $employee->shift;
        }

        $workingDay = strtolower($date->englishDayOfWeek);

        $matchingShifts = $employee->assignedShifts()
            ->filter(function (Shift $shift) use ($workingDay): bool {
                $workingDays = array_map('strtolower', $shift->working_days ?? []);

                return $workingDays === [] || in_array($workingDay, $workingDays, true);
            })
            ->sortBy(function (Shift $shift): string {
                return (string) ($shift->start_time ?? '23:59:59');
            })
            ->values();

        if ($matchingShifts->isNotEmpty()) {
            return $matchingShifts->first();
        }

        return $employee->shift;
    }

    private function isEmployeeScheduledToWork(Employee $employee, Carbon $date): bool
    {
        if ($employee->hasShiftSchedule()) {
            if ($employee->scheduledShiftForDate($date) !== null) {
                return true;
            }

            if ($employee->hasWeeklyShiftSchedule()) {
                return false;
            }

            // Only dated rows and this date has none: use the employee's main shift.
            $mainDays = $employee->shift?->working_days ?: [
                'saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday',
            ];

            return in_array(strtolower($date->englishDayOfWeek), $mainDays, true);
        }

        $workingDays = $employee->assignedShifts()
            ->flatMap(fn (Shift $shift) => $shift->working_days ?? [])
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


