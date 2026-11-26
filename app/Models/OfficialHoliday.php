<?php

namespace App\Models;

use App\Models\Concerns\ScopesByCompanyMembership;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class OfficialHoliday extends Model
{
    use ScopesByCompanyMembership;

    protected $fillable = [
        'company_id',
        'title',
        'holiday_date',
        'is_paid',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_paid' => 'boolean',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function syncRelatedRecords(): void
    {
        $holidayDate = $this->holiday_date instanceof Carbon
            ? $this->holiday_date->toDateString()
            : Carbon::parse($this->holiday_date)->toDateString();

        DB::transaction(function () use ($holidayDate): void {
            Attendance::query()
                ->where('company_id', $this->company_id)
                ->whereDate('work_date', $holidayDate)
                ->update([
                    'status' => 'holiday',
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'notes' => $this->title ?: 'يوم عطلة رسمية',
                ]);

            $company = Company::query()->find($this->company_id);

            if (! $company) {
                return;
            }

            PayrollRun::query()
                ->where('company_id', $this->company_id)
                ->whereDate('period_start', '<=', $holidayDate)
                ->whereDate('period_end', '>=', $holidayDate)
                ->get()
                ->each(function (PayrollRun $run) use ($company): void {
                    if ($run->status !== 'draft') {
                        return;
                    }

                    app(PayrollService::class)->calculate(
                        $company,
                        $run->period_start->copy(),
                        $run->period_end->copy(),
                    );
                });
        });
    }
}
