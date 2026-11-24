<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeShiftSchedule extends Model
{
    protected $fillable = ['employee_id', 'shift_id', 'days', 'start_date', 'end_date'];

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
