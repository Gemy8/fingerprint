<?php

namespace App\Models;

use App\Models\Concerns\DeletesUploadedFiles;
use App\Models\Concerns\ScopesByCompanyMembership;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use DeletesUploadedFiles;
    use ScopesByCompanyMembership;

    protected array $uploadedFileAttributes = [
        'photo',
    ];

    protected $fillable = [
        'company_id',
        'department_id',
        'shift_id',
        'name',
        'employee_code',
        'biometric_code',
        'phone',
        'email',
        'salary',
        'overtime_hour_rate',
        'monthly_bonus',
        'insurance_deduction',
        'admin_deduction',
        'cl_deduction',
        'loan_balance',
        'loan_installment',
        'hire_date',
        'annual_leave_days',
        'casual_leave_days',
        'sick_leave_days',
        'photo',
        'status',
        'location_restricted',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'overtime_hour_rate' => 'decimal:2',
            'monthly_bonus' => 'decimal:2',
            'insurance_deduction' => 'decimal:2',
            'admin_deduction' => 'decimal:2',
            'cl_deduction' => 'decimal:2',
            'loan_balance' => 'decimal:2',
            'loan_installment' => 'decimal:2',
            'hire_date' => 'date',
            'annual_leave_days' => 'integer',
            'casual_leave_days' => 'integer',
            'sick_leave_days' => 'integer',
            'status' => 'boolean',
            'location_restricted' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function shifts()
    {
        return $this->belongsToMany(Shift::class, 'employee_shift')
            ->withTimestamps();
    }

    /**
     * Explicit weekly shift assignments. They take precedence over legacy shifts.
     */
    public function shiftSchedules()
    {
        return $this->hasMany(EmployeeShiftSchedule::class);
    }

    public function hasShiftSchedule(): bool
    {
        return $this->relationLoaded('shiftSchedules')
            ? $this->shiftSchedules->isNotEmpty()
            : $this->shiftSchedules()->exists();
    }

    public function scheduledShiftForDate(Carbon|string $date): ?Shift
    {
        $date = Carbon::parse($date)->startOfDay();
        $day = strtolower($date->englishDayOfWeek);
        $schedules = $this->relationLoaded('shiftSchedules')
            ? $this->shiftSchedules
            : $this->shiftSchedules()->with('shift')->get();

        // A dated row wins over weekly rows. An empty end date means "open-ended":
        // it stays valid until another dated row starts. If several match,
        // the one with the latest start date wins.
        $datedShift = $schedules
            ->filter(fn (EmployeeShiftSchedule $schedule): bool => $schedule->start_date !== null
                && $date->greaterThanOrEqualTo($schedule->start_date)
                && ($schedule->end_date === null || $date->lessThanOrEqualTo($schedule->end_date)))
            ->sortByDesc(fn (EmployeeShiftSchedule $schedule) => $schedule->start_date->timestamp)
            ->first();

        if ($datedShift) {
            return $datedShift->shift;
        }

        return $schedules
            ->filter(fn (EmployeeShiftSchedule $schedule): bool => $schedule->start_date === null)
            ->first(fn (EmployeeShiftSchedule $schedule): bool => in_array($day, $schedule->days ?? [], true))
            ?->shift;
    }

    /**
     * True when the employee has weekly (day-name) schedule rows.
     * With weekly rows, a day that is not listed is an off day. With only dated rows,
     * days outside the dates fall back to the employee's main shift.
     */
    public function hasWeeklyShiftSchedule(): bool
    {
        $schedules = $this->relationLoaded('shiftSchedules')
            ? $this->shiftSchedules
            : $this->shiftSchedules()->get();

        return $schedules->contains(fn (EmployeeShiftSchedule $schedule): bool => $schedule->start_date === null);
    }

    public function assignedShifts()
    {
        return collect([$this->shift])
            ->merge($this->relationLoaded('shifts') ? $this->shifts : $this->shifts()->get())
            ->filter()
            ->unique('id')
            ->values();
    }

    public function assignedShiftIds(): array
    {
        return $this->assignedShifts()->pluck('id')->all();
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /** حساب بوابة الموظفين (تسجيل الحضور من الموقع). */
    public function account()
    {
        return $this->hasOne(EmployeeAccount::class);
    }

    /** المواقع المسموح للموظف بتسجيل البصمة منها (تُستخدم عند تفعيل location_restricted). */
    public function locations()
    {
        return $this->belongsToMany(Location::class, 'employee_location')->withTimestamps();
    }

    public function payrollItems()
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function payrollAdjustments()
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    public function loans()
    {
        return $this->hasMany(EmployeeLoan::class);
    }
}

