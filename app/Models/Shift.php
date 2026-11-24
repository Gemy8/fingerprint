<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'name',
        'company_id',
        'start_time',
        'end_time',
        'late_after',
        'overtime_policy',
        'overtime_max_hours',
        'break_time',
        'color',
        'working_days',
        'status',
        'is_default',
    ];

    protected $casts = [
        'working_days' => 'array',
        'status' => 'boolean',
        'is_default' => 'boolean',
        'overtime_max_hours' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
