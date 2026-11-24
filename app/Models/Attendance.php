<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'employee_id',
        'company_id',
        'shift_id',
        'device_id',
        'work_date',
        'check_in_time',
        'check_out_time',
        'total_hours',
        'late_minutes',
        'overtime_minutes',
        'overtime_approved_by',
        'overtime_approved_at',
        'early_leave_minutes',
        'is_overnight',
        'status',
        'source',
        'attendance_type',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
            'total_hours' => 'decimal:2',
            'overtime_approved_at' => 'datetime',
            'is_overnight' => 'boolean',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function overtimeApprover()
    {
        return $this->belongsTo(User::class, 'overtime_approved_by');
    }
}
