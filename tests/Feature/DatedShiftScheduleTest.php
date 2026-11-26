<?php

namespace Tests\Feature;

use App\Filament\Resources\Employees\Concerns\HandlesShiftAssignments;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\FingerprintLog;
use App\Models\Shift;
use App\Services\AttendanceEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DatedShiftScheduleTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function company(): Company
    {
        $this->n++;

        return Company::forceCreate(['name' => 'C', 'slug' => 'c'.$this->n, 'status' => true]);
    }

    /** Main shift works Saturday to Thursday (Friday is off). */
    private function shift(Company $c, string $start = '09:00:00', string $end = '17:00:00', ?array $days = null): Shift
    {
        return Shift::forceCreate([
            'company_id' => $c->id, 'name' => 'S', 'start_time' => $start, 'end_time' => $end, 'late_after' => 0,
            'working_days' => $days ?? ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
        ]);
    }

    private function employee(Company $c, Shift $s): Employee
    {
        $this->n++;

        return Employee::forceCreate([
            'company_id' => $c->id, 'shift_id' => $s->id, 'employee_code' => 'E'.$this->n,
            'biometric_code' => 'B'.$this->n, 'name' => 'Emp'.$this->n, 'salary' => 2600,
        ]);
    }

    private function dated(Employee $e, Shift $s, string $start, ?string $end = null): EmployeeShiftSchedule
    {
        return EmployeeShiftSchedule::create([
            'employee_id' => $e->id, 'shift_id' => $s->id, 'days' => [], 'start_date' => $start, 'end_date' => $end,
        ]);
    }

    private function punch(Company $c, Employee $e, string $in, string $out): void
    {
        foreach ([[$in, 'in'], [$out, 'out']] as [$t, $type]) {
            FingerprintLog::forceCreate(['company_id' => $c->id, 'punch_code' => $e->biometric_code, 'punch_time' => $t, 'type' => $type, 'source' => 'device']);
        }
    }

    private function process(Company $c, string $date): void
    {
        app(AttendanceEngineService::class)->processDaily($date, $c->id);
    }

    public function test_empty_end_date_is_open_ended(): void
    {
        $c = $this->company();
        $night = $this->shift($c, '22:00:00', '06:00:00');
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $night, '2026-10-05');

        $e = $e->fresh();
        $this->assertNull($e->scheduledShiftForDate('2026-10-04'));
        $this->assertEquals($night->id, $e->scheduledShiftForDate('2026-10-05')?->id);
        $this->assertEquals($night->id, $e->scheduledShiftForDate('2026-10-20')?->id);
        $this->assertEquals($night->id, $e->scheduledShiftForDate('2027-03-01')?->id);
    }

    public function test_closed_range_covers_only_its_days(): void
    {
        $c = $this->company();
        $other = $this->shift($c, '12:00:00', '20:00:00');
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $other, '2026-10-05', '2026-10-07');

        $e = $e->fresh();
        $this->assertEquals($other->id, $e->scheduledShiftForDate('2026-10-07')?->id);
        $this->assertNull($e->scheduledShiftForDate('2026-10-08'));
    }

    public function test_adjacent_ranges_switch_on_the_start_date(): void
    {
        $c = $this->company();
        $a = $this->shift($c, '08:00:00', '16:00:00');
        $b = $this->shift($c, '14:00:00', '22:00:00');
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $a, '2026-10-05', '2026-10-09');
        $this->dated($e, $b, '2026-10-10');

        $e = $e->fresh();
        $this->assertEquals($a->id, $e->scheduledShiftForDate('2026-10-09')?->id);
        $this->assertEquals($b->id, $e->scheduledShiftForDate('2026-10-10')?->id);
        $this->assertEquals($b->id, $e->scheduledShiftForDate('2026-12-31')?->id);
    }

    public function test_overlapping_ranges_are_rejected(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e = $this->employee($c, $s);
        $this->dated($e, $s, '2026-10-05', '2026-10-10');

        $this->expectException(\InvalidArgumentException::class);
        $this->dated($e, $s, '2026-10-08', '2026-10-12');
    }

    public function test_open_ended_row_overlaps_any_later_row(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e = $this->employee($c, $s);
        $this->dated($e, $s, '2026-10-05');

        $this->expectException(\InvalidArgumentException::class);
        $this->dated($e, $s, '2026-11-01', '2026-11-02');
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e = $this->employee($c, $s);

        $this->expectException(\InvalidArgumentException::class);
        $this->dated($e, $s, '2026-10-10', '2026-10-05');
    }

    public function test_other_employees_ranges_do_not_conflict(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e1 = $this->employee($c, $s);
        $e2 = $this->employee($c, $s);
        $this->dated($e1, $s, '2026-10-05');
        $this->dated($e2, $s, '2026-10-05');

        $this->assertEquals(2, EmployeeShiftSchedule::count());
    }

    public function test_editing_a_row_does_not_conflict_with_itself(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e = $this->employee($c, $s);
        $row = $this->dated($e, $s, '2026-10-05', '2026-10-09');
        $row->update(['end_date' => '2026-10-12']);

        $this->assertEquals('2026-10-12', $row->fresh()->end_date->toDateString());
    }

    public function test_gap_day_with_only_dated_rows_is_absent_on_main_shift_working_day(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $main = $this->shift($c));
        $this->dated($e, $this->shift($c, '12:00:00', '20:00:00'), '2026-10-12', '2026-10-13');

        $this->process($c, '2026-10-05'); // Monday, no dated row, main shift works Monday

        $this->assertEquals('absent', Attendance::where('employee_id', $e->id)->first()?->status);
    }

    public function test_gap_day_on_main_shift_day_off_is_not_absent(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $this->shift($c, '12:00:00', '20:00:00'), '2026-10-12', '2026-10-13');

        $this->process($c, '2026-10-09'); // Friday, off for the main shift

        $this->assertNull(Attendance::where('employee_id', $e->id)->where('status', 'absent')->first());
    }

    public function test_gap_day_punches_use_the_main_shift(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $this->shift($c, '12:00:00', '20:00:00'), '2026-10-12', '2026-10-13');
        $this->punch($c, $e, '2026-10-05 09:30:00', '2026-10-05 17:00:00');

        $this->process($c, '2026-10-05');

        $this->assertEquals(30, Attendance::where('employee_id', $e->id)->first()->late_minutes);
    }

    public function test_dated_shift_is_used_on_its_dates(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->dated($e, $this->shift($c, '12:00:00', '20:00:00'), '2026-10-05');
        $this->punch($c, $e, '2026-10-05 12:30:00', '2026-10-05 20:00:00');

        $this->process($c, '2026-10-05');

        $this->assertEquals(30, Attendance::where('employee_id', $e->id)->first()->late_minutes);
    }

    public function test_weekly_rows_keep_unlisted_days_as_off_days(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $e = $this->employee($c, $s);
        EmployeeShiftSchedule::create(['employee_id' => $e->id, 'shift_id' => $s->id, 'days' => ['monday']]);

        $this->process($c, '2026-10-06'); // Tuesday is not in the weekly rows

        $this->assertNull(Attendance::where('employee_id', $e->id)->where('status', 'absent')->first());
    }

    public function test_employee_form_rejects_overlapping_ranges(): void
    {
        $handler = new class
        {
            use HandlesShiftAssignments;

            public function run(array $data): array
            {
                return $this->storeAdditionalShiftIds($data);
            }
        };

        $this->expectException(ValidationException::class);
        $handler->run([
            'shift_assignment_mode' => 'weekly',
            'weekly_shift_schedule' => [
                ['shift_id' => 1, 'days' => [], 'start_date' => '2026-10-05', 'end_date' => null],
                ['shift_id' => 2, 'days' => [], 'start_date' => '2026-10-20', 'end_date' => '2026-10-25'],
            ],
        ]);
    }

    public function test_employee_form_accepts_back_to_back_ranges(): void
    {
        $handler = new class
        {
            use HandlesShiftAssignments;

            public function run(array $data): array
            {
                return $this->storeAdditionalShiftIds($data);
            }
        };

        $out = $handler->run([
            'shift_assignment_mode' => 'weekly',
            'weekly_shift_schedule' => [
                ['shift_id' => 1, 'days' => [], 'start_date' => '2026-10-05', 'end_date' => '2026-10-09'],
                ['shift_id' => 2, 'days' => [], 'start_date' => '2026-10-10', 'end_date' => null],
            ],
        ]);

        $this->assertEquals(1, $out['shift_id']);
    }
}
