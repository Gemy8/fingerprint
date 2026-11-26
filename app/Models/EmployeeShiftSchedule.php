<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class EmployeeShiftSchedule extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = ['company_id', 'employee_id', 'shift_id', 'days', 'start_date', 'end_date'];

    protected static function booted(): void
    {
        static::saving(function (self $schedule): void {
            $employee = Employee::withoutGlobalScopes()->find($schedule->employee_id);
            $shift = Shift::withoutGlobalScopes()->find($schedule->shift_id);

            if (! $employee || ! $shift || (int) $employee->company_id !== (int) $shift->company_id) {
                throw new InvalidArgumentException('الوردية والموظف يجب أن يكونا من نفس الشركة.');
            }

            $schedule->company_id = $employee->company_id;

            if ($schedule->start_date !== null) {
                if ($schedule->end_date !== null && $schedule->end_date->lt($schedule->start_date)) {
                    throw new InvalidArgumentException('تاريخ نهاية الوردية قبل تاريخ البداية.');
                }

                $overlaps = self::withoutGlobalScopes()
                    ->where('employee_id', $schedule->employee_id)
                    ->whereNotNull('start_date')
                    ->when($schedule->exists, fn ($q) => $q->where('id', '!=', $schedule->id))
                    ->get()
                    ->contains(fn (self $other): bool => self::datedRangesOverlap(
                        $schedule->start_date, $schedule->end_date, $other->start_date, $other->end_date,
                    ));

                if ($overlaps) {
                    throw new InvalidArgumentException('فترة الوردية تتداخل مع فترة أخرى لنفس الموظف.');
                }
            }
        });
    }

    /** A null end date means open-ended. */
    public static function datedRangesOverlap($aStart, $aEnd, $bStart, $bEnd): bool
    {
        return $aStart->lte($bEnd ?? $aStart->copy()->addCenturies(10))
            && $bStart->lte($aEnd ?? $bStart->copy()->addCenturies(10));
    }

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }
}
