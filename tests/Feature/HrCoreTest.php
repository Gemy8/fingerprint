<?php

namespace Tests\Feature;

use App\Exceptions\PayrollRunLockedException;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Device;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\FingerprintLog;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceEngineService;
use App\Services\DeviceAttendanceSyncService;
use App\Services\PayrollService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HrCoreTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function company(string $name = 'A'): Company
    {
        $this->n++;

        return Company::forceCreate(['name' => $name, 'slug' => $name.$this->n, 'status' => true]);
    }

    private function shift(Company $c, string $start = '09:00:00', string $end = '17:00:00'): Shift
    {
        return Shift::forceCreate([
            'company_id' => $c->id, 'name' => 'S', 'start_time' => $start, 'end_time' => $end,
            'late_after' => 0, 'working_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
        ]);
    }

    private function employee(Company $c, Shift $s, array $extra = []): Employee
    {
        $this->n++;

        return Employee::forceCreate(array_merge([
            'company_id' => $c->id, 'shift_id' => $s->id, 'employee_code' => 'E'.$this->n,
            'biometric_code' => 'B'.$this->n, 'name' => 'Emp'.$this->n, 'salary' => 2600,
        ], $extra));
    }

    private function attendance(Employee $e, string $date, array $extra = []): Attendance
    {
        $row = Attendance::forceCreate(array_merge([
            'employee_id' => $e->id, 'company_id' => $e->company_id, 'work_date' => $date,
            'status' => 'present', 'source' => 'manual', 'attendance_type' => 'normal',
            'late_minutes' => 0, 'overtime_minutes' => 0, 'early_leave_minutes' => 0,
        ], $extra));

        // SQLite stores the date cast as "Y-m-d 00:00:00"; MySQL DATE columns store "Y-m-d". Mimic MySQL.
        DB::table('attendances')->update(['work_date' => DB::raw('substr(work_date, 1, 10)')]);

        return $row;
    }

    private function runFor(Company $c, string $from = '2026-10-05', string $to = '2026-10-05')
    {
        return app(PayrollService::class)->calculate($c, Carbon::parse($from), Carbon::parse($to));
    }

    public function test_overtime_uses_hourly_rate_when_employee_rate_is_zero(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c), ['overtime_hour_rate' => 0]);
        $this->attendance($e, '2026-10-05', ['overtime_minutes' => 120, 'overtime_approved_at' => now()]);

        $item = $this->runFor($c)->items->first();

        $this->assertGreaterThan(0, (float) $item->overtime_pay);
        $this->assertEquals(2.0, (float) $item->overtime_hours);
    }

    public function test_explicit_overtime_rate_is_used(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c), ['overtime_hour_rate' => 20]);
        $this->attendance($e, '2026-10-05', ['overtime_minutes' => 120, 'overtime_approved_at' => now()]);

        $this->assertEquals(40.0, (float) $this->runFor($c)->items->first()->overtime_pay);
    }

    public function test_approved_run_cannot_be_recalculated_but_draft_can(): void
    {
        $c = $this->company();
        $this->employee($c, $this->shift($c));
        $run = $this->runFor($c);
        $this->assertEquals('draft', $run->status);
        $this->runFor($c); // draft rerun is fine

        $run->update(['status' => 'approved']);

        try {
            $this->runFor($c);
            $this->fail('Expected PayrollRunLockedException');
        } catch (PayrollRunLockedException) {
            $this->assertEquals('approved', $run->fresh()->status);
        }
    }

    public function test_approved_paid_permission_cancels_lateness_deduction(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->attendance($e, '2026-10-05', ['status' => 'late', 'late_minutes' => 60]);
        LeaveRequest::forceCreate([
            'company_id' => $c->id, 'employee_id' => $e->id, 'leave_type' => 'permission',
            'start_date' => '2026-10-05', 'end_date' => '2026-10-05', 'start_time' => '09:00', 'end_time' => '10:00',
            'minutes_count' => 60, 'is_paid' => true, 'status' => 'approved',
        ]);

        $item = $this->runFor($c)->items->first();
        $this->assertEquals(0.0, (float) $item->delay_deduction);
        $this->assertEquals(0, (int) $item->delay_minutes);
    }

    public function test_unpaid_or_pending_permission_does_not_cancel_lateness(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->attendance($e, '2026-10-05', ['status' => 'late', 'late_minutes' => 60]);
        LeaveRequest::forceCreate([
            'company_id' => $c->id, 'employee_id' => $e->id, 'leave_type' => 'permission',
            'start_date' => '2026-10-05', 'end_date' => '2026-10-05', 'minutes_count' => 60,
            'is_paid' => true, 'status' => 'pending',
        ]);

        $this->assertEquals(60, (int) $this->runFor($c)->items->first()->delay_minutes);
    }

    public function test_same_punch_code_and_time_in_two_companies_do_not_overwrite_each_other(): void
    {
        $a = $this->company('A');
        $b = $this->company('B');
        $da = Device::forceCreate(['company_id' => $a->id, 'ip_address' => '10.0.0.1', 'port' => 4370]);
        $db = Device::forceCreate(['company_id' => $b->id, 'ip_address' => '10.0.0.2', 'port' => 4370]);
        $log = [['id' => '7', 'timestamp' => '2026-10-05 09:00:00', 'type' => 0]];

        $svc = app(DeviceAttendanceSyncService::class);
        $svc->syncDevice($da, $log);
        $svc->syncDevice($db, $log);

        $this->assertEquals(1, FingerprintLog::where('company_id', $a->id)->count());
        $this->assertEquals(1, FingerprintLog::where('company_id', $b->id)->count());

        $svc->syncDevice($da, $log); // same device again: still idempotent
        $this->assertEquals(1, FingerprintLog::where('company_id', $a->id)->count());
    }

    public function test_viewer_role_has_no_payroll_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $role = \Spatie\Permission\Models\Role::findByName('موظف', 'web');
        $this->assertFalse($role->hasPermissionTo('payroll.view'));
        $this->assertTrue($role->hasPermissionTo('attendance.view'));
    }

    public function test_viewer_role_gets_403_on_payroll_print_and_accountant_gets_200(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $c = $this->company();
        $this->employee($c, $this->shift($c));
        $run = $this->runFor($c);

        foreach (['موظف' => 403, 'المحاسب' => 200] as $role => $expected) {
            $this->n++;
            $u = User::forceCreate(['name' => 'u', 'email' => "u{$this->n}@x.test", 'password' => 'x', 'role' => 'employee', 'company_id' => $c->id]);
            $u->assignRole($role);
            DB::table('company_user')->insert(['company_id' => $c->id, 'user_id' => $u->id, 'is_active' => true]);
            $this->actingAs($u);
            $this->setWebMode();
            $this->get(route('payroll-reports.print', $run))->assertStatus($expected);
        }
    }

    private function setWebMode(): void
    {
        $this->app['env'];
        $ref = new \ReflectionProperty($this->app, 'isRunningInConsole');
        $ref->setAccessible(true);
        $ref->setValue($this->app, false);
    }

    public function test_shift_schedule_gets_company_id_and_is_scoped(): void
    {
        $a = $this->company('A');
        $b = $this->company('B');
        $ea = $this->employee($a, $sa = $this->shift($a));
        $eb = $this->employee($b, $sb = $this->shift($b));
        $sched = EmployeeShiftSchedule::create(['employee_id' => $ea->id, 'shift_id' => $sa->id, 'days' => ['monday']]);
        EmployeeShiftSchedule::create(['employee_id' => $eb->id, 'shift_id' => $sb->id, 'days' => ['monday']]);
        $this->assertEquals($a->id, $sched->company_id);

        $this->n++;
        $u = User::forceCreate(['name' => 'u', 'email' => "u{$this->n}@x.test", 'password' => 'x', 'role' => 'employee', 'company_id' => $a->id]);
        DB::table('company_user')->insert(['company_id' => $a->id, 'user_id' => $u->id, 'is_active' => true]);
        $this->actingAs($u);
        $this->setWebMode();

        $this->assertEquals(1, EmployeeShiftSchedule::count());
    }

    public function test_shift_schedule_rejects_shift_from_another_company(): void
    {
        $a = $this->company('A');
        $b = $this->company('B');
        $ea = $this->employee($a, $this->shift($a));
        $sb = $this->shift($b);

        $this->expectException(\InvalidArgumentException::class);
        EmployeeShiftSchedule::create(['employee_id' => $ea->id, 'shift_id' => $sb->id, 'days' => ['monday']]);
    }

    public function test_weekly_schedule_overrides_employee_shift(): void
    {
        $c = $this->company();
        $day = $this->shift($c, '09:00:00', '17:00:00');
        $night = $this->shift($c, '22:00:00', '06:00:00');
        $e = $this->employee($c, $day);
        EmployeeShiftSchedule::create(['employee_id' => $e->id, 'shift_id' => $night->id, 'days' => ['monday']]);

        $this->assertEquals($night->id, $e->fresh()->scheduledShiftForDate('2026-10-05')?->id); // Monday
    }

    public function test_engine_marks_late_early_and_absent(): void
    {
        $c = $this->company();
        $s = $this->shift($c);
        $late = $this->employee($c, $s);
        $absent = $this->employee($c, $s);
        foreach ([['2026-10-05 09:30:00', 'in'], ['2026-10-05 16:00:00', 'out']] as [$t, $type]) {
            FingerprintLog::forceCreate(['company_id' => $c->id, 'punch_code' => $late->biometric_code, 'punch_time' => $t, 'type' => $type, 'source' => 'device']);
        }

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);

        $row = Attendance::where('employee_id', $late->id)->first();
        $this->assertEquals(30, $row->late_minutes);
        $this->assertEquals(60, $row->early_leave_minutes);
        $this->assertEquals('absent', Attendance::where('employee_id', $absent->id)->first()->status);
    }

    public function test_payroll_math_matches_hand_calculation(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c), ['salary' => 2600, 'monthly_bonus' => 100, 'insurance_deduction' => 50]);
        $this->attendance($e, '2026-10-05', ['status' => 'late', 'late_minutes' => 60, 'early_leave_minutes' => 120]);

        // hourly = 2600 / (26*8) = 12.5 ; late 12.5 ; early 25
        $item = $this->runFor($c)->items->first();
        $this->assertEquals(2600 + 100 - 12.5 - 25 - 50, (float) $item->net_salary);
    }

    public function test_unauthenticated_report_request_redirects_instead_of_500(): void
    {
        $this->get('/reports/payroll/1/print')->assertRedirect();
    }
}
