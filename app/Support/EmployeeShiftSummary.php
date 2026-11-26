<?php

namespace App\Support;

use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Text shown for an employee's shifts in the employees list.
 * Kept out of the table class so it can be tested on its own.
 */
class EmployeeShiftSummary
{
    public const DAY_NAMES = [
        'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين',
        'tuesday' => 'الثلاثاء', 'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
    ];

    public const OFF_DAY = 'إجازة';

    public const NONE = 'بدون';

    /**
     * One line per shift range. Consecutive dated rows of the same shift are merged
     * into one range, and an empty end date is shown as open-ended.
     *
     * @return list<string>
     */
    public static function lines(Employee $employee): array
    {
        $schedules = self::schedules($employee);

        if ($schedules->isEmpty()) {
            $names = collect([$employee->shift?->name])
                ->merge($employee->relationLoaded('shifts') ? $employee->shifts->pluck('name') : $employee->shifts()->pluck('name'))
                ->filter()
                ->unique()
                ->values();

            return [$names->isNotEmpty() ? $names->implode('، ') : self::NONE];
        }

        $lines = [];

        foreach (self::datedSegments($schedules) as $segment) {
            $lines[] = $segment['name'].': '.self::range($segment['start'], $segment['end']);
        }

        foreach ($schedules->filter(fn ($s) => $s->start_date === null) as $row) {
            $days = collect($row->days ?? [])->map(fn ($day) => self::DAY_NAMES[$day] ?? $day)->implode('، ');
            $lines[] = ($row->shift?->name ?? 'وردية').': '.$days;
        }

        return $lines;
    }

    /**
     * One short line, e.g. "المسائية: 1/11 - 15/11 • الصباحية: السبت - الخميس".
     * Dates drop the year when they fall in the current year, and consecutive
     * weekly days become a day range.
     */
    public static function line(Employee $employee): string
    {
        $schedules = self::schedules($employee);

        if ($schedules->isEmpty()) {
            return self::lines($employee)[0];
        }

        $parts = [];

        foreach (self::datedSegments($schedules) as $segment) {
            $parts[] = $segment['name'].': '.self::shortRange($segment['start'], $segment['end']);
        }

        foreach ($schedules->filter(fn ($s) => $s->start_date === null) as $row) {
            $parts[] = ($row->shift?->name ?? 'وردية').': '.self::shortDays($row->days ?? []);
        }

        return implode(' • ', $parts);
    }

    public static function range(CarbonInterface $start, ?CarbonInterface $end): string
    {
        if ($end === null) {
            return 'من '.$start->format('Y/m/d').' - مفتوحة';
        }

        if ($end->isSameDay($start)) {
            return $start->format('Y/m/d');
        }

        return $start->format('Y/m/d').' - '.$end->format('Y/m/d');
    }

    /** Short date: "5/11" inside the current year, "5/1/2027" outside it. */
    public static function shortDate(CarbonInterface $date): string
    {
        return $date->year === now()->year ? $date->format('j/n') : $date->format('j/n/Y');
    }

    public static function shortRange(CarbonInterface $start, ?CarbonInterface $end): string
    {
        if ($end === null) {
            return 'من '.self::shortDate($start).' - مفتوحة';
        }

        if ($end->isSameDay($start)) {
            return self::shortDate($start);
        }

        return self::shortDate($start).' - '.self::shortDate($end);
    }

    /** Consecutive weekdays collapse into a range: "السبت - الخميس". */
    public static function shortDays(array $days): string
    {
        $order = array_flip(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday']);

        $keys = collect($days)->filter(fn ($day) => isset($order[$day]))->sortBy(fn ($day) => $order[$day])->values();

        if ($keys->isEmpty()) {
            return collect($days)->map(fn ($day) => self::DAY_NAMES[$day] ?? $day)->implode('، ');
        }

        $runs = [];
        $run = [$keys->first()];

        foreach ($keys->slice(1) as $day) {
            if ($order[$day] === $order[end($run)] + 1) {
                $run[] = $day;
            } else {
                $runs[] = $run;
                $run = [$day];
            }
        }

        $runs[] = $run;

        return collect($runs)->map(function (array $run): string {
            $first = self::DAY_NAMES[$run[0]];

            if (count($run) === 1) {
                return $first;
            }

            return $first.' - '.self::DAY_NAMES[end($run)];
        })->implode('، ');
    }

    /** Name of the shift the employee works on the given day (today by default). */
    public static function shiftNameForDate(Employee $employee, Carbon|string|null $date = null): string
    {
        $date = $date ? Carbon::parse($date) : now();

        if (! $employee->hasShiftSchedule()) {
            $names = $employee->assignedShifts()->pluck('name')->filter();

            return $names->isNotEmpty() ? $names->implode('، ') : self::NONE;
        }

        $scheduled = $employee->scheduledShiftForDate($date);

        if ($scheduled) {
            return $scheduled->name;
        }

        // Only dated rows: days outside the dates use the main shift.
        if (! $employee->hasWeeklyShiftSchedule()) {
            return $employee->shift?->name ?? self::NONE;
        }

        return self::OFF_DAY;
    }

    private static function schedules(Employee $employee): Collection
    {
        return $employee->relationLoaded('shiftSchedules')
            ? $employee->shiftSchedules
            : $employee->shiftSchedules()->with('shift')->get();
    }

    /**
     * Consecutive dated rows of the same shift merged into segments.
     *
     * @return list<array{shift_id: mixed, name: string, start: CarbonInterface, end: ?CarbonInterface}>
     */
    private static function datedSegments(Collection $schedules): array
    {
        $segments = [];

        foreach ($schedules->filter(fn ($s) => $s->start_date !== null)->sortBy(fn ($s) => $s->start_date->timestamp) as $row) {
            $last = count($segments) - 1;

            if ($last >= 0 && $segments[$last]['shift_id'] === $row->shift_id) {
                $previousEnd = $segments[$last]['end'];

                if ($previousEnd === null) {
                    continue; // already open-ended, nothing left to extend
                }

                if ($row->start_date->lte($previousEnd->copy()->addDay())) {
                    $segments[$last]['end'] = $row->end_date === null
                        ? null
                        : ($row->end_date->gt($previousEnd) ? $row->end_date : $previousEnd);

                    continue;
                }
            }

            $segments[] = [
                'shift_id' => $row->shift_id,
                'name' => $row->shift?->name ?? 'وردية',
                'start' => $row->start_date,
                'end' => $row->end_date,
            ];
        }

        return $segments;
    }
}
