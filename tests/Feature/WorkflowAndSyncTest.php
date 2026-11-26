<?php

namespace Tests\Feature;

use App\Exceptions\PayrollRunLockedException;
use App\Exceptions\PayrollStateException;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Device;
use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\FingerprintLog;
use App\Models\LeaveRequest;
use App\Models\LoanDeduction;
use App\Models\PayrollRun;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceEngineService;
use App\Services\PayrollApprovalService;
use App\Services\PayrollService;
use App\Services\ZKTecoService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkflowAndSyncTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function company(array $extra = []): Company
    {
        $this->n++;

        return Company::forceCreate(array_merge(['name' => 'C'.$this->n, 'slug' => 'c'.$this->n, 'status' => true], $extra));
    }

    private function shift(Company $c, string $start = '09:00:00', string $end = '17:00:00'): Shift
    {
        return Shift::forceCreate([
            'company_id' => $c->id, 'name' => 'S', 'start_time' => $start, 'end_time' => $end, 'late_after' => 0,
            'working_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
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

    private function userWithRole(Company $c, string $role): User
    {
        $this->seed(RolePermissionSeeder::class);
        $this->n++;
        $u = User::forceCreate(['name' => 'u', 'email' => "w{$this->n}@x.test", 'password' => 'x', 'role' => 'employee', 'company_id' => $c->id, 'status' => true]);
        $u->assignRole($role);
        DB::table('company_user')->insert(['company_id' => $c->id, 'user_id' => $u->id, 'is_active' => true]);

        return $u;
    }

    private function runFor(Company $c, string $from = '2026-10-05', string $to = '2026-10-05'): PayrollRun
    {
        return app(PayrollService::class)->calculate($c, Carbon::parse($from), Carbon::parse($to));
    }

    private function punch(Company $c, Employee $e, string $time, ?string $type = null): void
    {
        FingerprintLog::forceCreate(['company_id' => $c->id, 'punch_code' => $e->biometric_code, 'punch_time' => $time, 'type' => $type, 'source' => 'device']);
    }

    // ---------- payroll approval workflow ----------

    public function test_only_manager_role_can_approve_and_accountant_cannot(): void
    {
        $c = $this->company();
        $this->employee($c, $this->shift($c));
        $accountant = $this->userWithRole($c, 'المحاسب');
        $manager = $this->userWithRole($c, 'المدير');
        $run = $this->runFor($c);

        try {
            app(PayrollApprovalService::class)->approve($run, $accountant);
            $this->fail('accountant must not approve');
        } catch (AuthorizationException) {
            $this->assertEquals('draft', $run->fresh()->status);
        }

        $approved = app(PayrollApprovalService::class)->approve($run, $manager);
        $this->assertEquals('approved', $approved->status);
        $this->assertEquals($manager->id, $approved->approved_by);
        $this->assertNotNull($approved->approved_at);
    }

    public function test_manager_of_another_company_cannot_approve(): void
    {
        $a = $this->company();
        $b = $this->company();
        $this->employee($a, $this->shift($a));
        $managerB = $this->userWithRole($b, 'المدير');

        $this->expectException(AuthorizationException::class);
        app(PayrollApprovalService::class)->approve($this->runFor($a), $managerB);
    }

    public function test_full_cycle_draft_approved_paid_and_locking(): void
    {
        $c = $this->company();
        $this->employee($c, $this->shift($c));
        $manager = $this->userWithRole($c, 'المدير');
        $svc = app(PayrollApprovalService::class);
        $run = $this->runFor($c);

        $svc->approve($run, $manager);
        try {
            $this->runFor($c);
            $this->fail('approved run must be locked');
        } catch (PayrollRunLockedException) {
        }

        // reopen -> draft -> recalculation allowed again
        $svc->reopen($run, $manager);
        $this->assertEquals('draft', $run->fresh()->status);
        $this->runFor($c);

        $svc->approve($run, $manager);
        $svc->markPaid($run, $manager);
        $this->assertEquals('paid', $run->fresh()->status);
        $this->assertNotNull($run->fresh()->paid_at);

        $this->expectException(PayrollStateException::class);
        $svc->reopen($run, $manager);
    }

    public function test_cannot_pay_a_draft_or_approve_an_empty_run(): void
    {
        $c = $this->company();
        $manager = $this->userWithRole($c, 'المدير');
        $svc = app(PayrollApprovalService::class);

        $empty = $this->runFor($c); // no employees -> no items
        try {
            $svc->approve($empty, $manager);
            $this->fail('empty run');
        } catch (PayrollStateException) {
        }

        $this->employee($c, $this->shift($c));
        $run = $this->runFor($c);
        $this->expectException(PayrollStateException::class);
        $svc->markPaid($run, $manager);
    }

    public function test_permissions_seeded_for_manager_not_for_accountant(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->assertTrue(\Spatie\Permission\Models\Role::findByName('المدير')->hasPermissionTo('payroll.approve'));
        $this->assertTrue(\Spatie\Permission\Models\Role::findByName('المدير')->hasPermissionTo('payroll.reopen'));
        $this->assertFalse(\Spatie\Permission\Models\Role::findByName('المحاسب')->hasPermissionTo('payroll.approve'));
        $this->assertFalse(\Spatie\Permission\Models\Role::findByName('موظف')->hasPermissionTo('payroll.approve'));
    }

    // ---------- loans tied to approval ----------

    public function test_loan_installment_counts_only_after_approval_and_last_one_is_capped(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $manager = $this->userWithRole($c, 'المدير');
        $svc = app(PayrollApprovalService::class);
        $loan = EmployeeLoan::forceCreate([
            'company_id' => $c->id, 'employee_id' => $e->id, 'amount' => 250, 'installment_months' => 3,
            'monthly_installment' => 100, 'start_date' => '2026-08-01', 'is_active' => true,
        ]);

        // a DRAFT run never "uses up" an installment: recalculating it keeps charging installment #1
        $draftA = $this->runFor($c, '2026-08-01', '2026-08-31');
        $this->runFor($c, '2026-08-01', '2026-08-31');
        $this->assertEquals(100.0, (float) $draftA->fresh()->items->first()->loan_deduction);
        // a second draft for the next month still charges #1 because #1 was never approved
        $draftB = $this->runFor($c, '2026-09-01', '2026-09-30');
        $this->assertEquals(1, LoanDeduction::where('payroll_run_id', $draftB->id)->first()->installment_number);

        // approve August -> installment 1 is real
        $svc->approve($draftA, $manager);
        $sep = $this->runFor($c, '2026-09-01', '2026-09-30');
        $this->assertEquals(2, LoanDeduction::where('payroll_run_id', $sep->id)->first()->installment_number);
        $svc->approve($sep, $manager);

        // third installment is only what is left: 250 - 200 = 50
        $oct = $this->runFor($c, '2026-10-01', '2026-10-31');
        $this->assertEquals(50.0, (float) $oct->items->first()->loan_deduction);
        $svc->approve($oct, $manager);

        // loan fully paid -> nothing in November
        $nov = $this->runFor($c, '2026-11-01', '2026-11-30');
        $this->assertEquals(0.0, (float) $nov->items->first()->loan_deduction);
        $this->assertEquals(250.0, (float) LoanDeduction::where('employee_loan_id', $loan->id)->whereHas('payrollRun', fn ($q) => $q->where('status', 'approved'))->sum('amount'));
    }

    public function test_reopening_a_run_releases_its_loan_installment(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $manager = $this->userWithRole($c, 'المدير');
        $svc = app(PayrollApprovalService::class);
        EmployeeLoan::forceCreate([
            'company_id' => $c->id, 'employee_id' => $e->id, 'amount' => 300, 'installment_months' => 3,
            'monthly_installment' => 100, 'start_date' => '2026-08-01', 'is_active' => true,
        ]);

        $aug = $this->runFor($c, '2026-08-01', '2026-08-31');
        $svc->approve($aug, $manager);
        $sep = $this->runFor($c, '2026-09-01', '2026-09-30');
        $this->assertEquals(2, LoanDeduction::where('payroll_run_id', $sep->id)->first()->installment_number);

        $svc->reopen($aug, $manager);
        $sep = $this->runFor($c, '2026-09-01', '2026-09-30');
        $this->assertEquals(1, LoanDeduction::where('payroll_run_id', $sep->id)->first()->installment_number);
    }

    // ---------- untyped punches ----------

    public function test_untyped_punches_first_is_in_last_is_out(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        // device with no in/out state: every punch typed "in" (or null)
        $this->punch($c, $e, '2026-10-05 09:20:00', 'in');
        $this->punch($c, $e, '2026-10-05 13:00:00', null);
        $this->punch($c, $e, '2026-10-05 16:30:00', 'in');

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $row = Attendance::where('employee_id', $e->id)->first();

        $this->assertEquals('2026-10-05 09:20:00', Carbon::parse($row->check_in_time)->toDateTimeString());
        $this->assertEquals('2026-10-05 16:30:00', Carbon::parse($row->check_out_time)->toDateTimeString());
        $this->assertEquals(20, $row->late_minutes);
        $this->assertEquals(30, $row->early_leave_minutes);
    }

    public function test_double_tap_within_five_minutes_is_one_punch(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->punch($c, $e, '2026-10-05 09:00:00');
        $this->punch($c, $e, '2026-10-05 09:01:30');

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);

        $this->assertEquals('missing_check_out', Attendance::where('employee_id', $e->id)->first()->status);
    }

    public function test_typed_punches_still_work(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->punch($c, $e, '2026-10-05 09:00:00', 'in');
        $this->punch($c, $e, '2026-10-05 12:00:00', 'out');
        $this->punch($c, $e, '2026-10-05 12:30:00', 'in');
        $this->punch($c, $e, '2026-10-05 17:00:00', 'out');

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $row = Attendance::where('employee_id', $e->id)->first();
        $this->assertEquals('2026-10-05 17:00:00', Carbon::parse($row->check_out_time)->toDateTimeString());
        $this->assertEquals('present', $row->status);
    }

    // ---------- overnight cutoff ----------

    public function test_overnight_shift_ending_at_eight_accepts_checkout_at_seven_thirty_untyped(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c, '22:00:00', '08:00:00'));
        $this->punch($c, $e, '2026-10-05 21:55:00');
        $this->punch($c, $e, '2026-10-06 07:30:00');

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $row = Attendance::where('employee_id', $e->id)->whereDate('work_date', '2026-10-05')->first();

        $this->assertNotNull($row->check_out_time);
        $this->assertEquals('2026-10-06 07:30:00', Carbon::parse($row->check_out_time)->toDateTimeString());
        $this->assertEquals(30, $row->early_leave_minutes);

        // the next day must not turn the 07:30 punch into a fake attendance row
        app(AttendanceEngineService::class)->processDaily('2026-10-06', $c->id);
        $this->assertNull(Attendance::where('employee_id', $e->id)->whereDate('work_date', '2026-10-06')->first()?->check_in_time);
    }

    public function test_overnight_typed_checkout_after_six_still_counts(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c, '22:00:00', '08:00:00'));
        $this->punch($c, $e, '2026-10-05 22:00:00', 'in');
        $this->punch($c, $e, '2026-10-06 08:05:00', 'out');

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $row = Attendance::where('employee_id', $e->id)->whereDate('work_date', '2026-10-05')->first();
        $this->assertEquals('2026-10-06 08:05:00', Carbon::parse($row->check_out_time)->toDateTimeString());
    }

    // ---------- approved leave ----------

    private function leave(Company $c, Employee $e, bool $paid, string $status = 'approved', string $date = '2026-10-05'): LeaveRequest
    {
        return LeaveRequest::create([
            'company_id' => $c->id, 'employee_id' => $e->id, 'leave_type' => 'annual', 'start_date' => $date, 'end_date' => $date,
            'is_paid' => $paid, 'status' => $status, 'days_count' => 1,
        ]);
    }

    public function test_approved_leave_day_is_leave_not_absent_and_paid_leave_costs_nothing(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->leave($c, $e, true);

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $this->assertEquals('leave', Attendance::where('employee_id', $e->id)->first()->status);

        $item = $this->runFor($c)->items->first();
        $this->assertEquals(0, $item->absence_days);
        $this->assertEquals(2600.0, (float) $item->net_salary);
    }

    public function test_unpaid_leave_still_deducts_one_day(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->leave($c, $e, false);

        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $this->assertEquals('leave', Attendance::where('employee_id', $e->id)->first()->status);

        $item = $this->runFor($c)->items->first();
        $this->assertEquals(1, $item->absence_days);
        $this->assertEquals(100.0, (float) $item->absence_deduction); // 2600 / 26
    }

    public function test_approving_leave_later_flips_existing_absent_row_and_rejecting_flips_back(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);
        $this->assertEquals('absent', Attendance::where('employee_id', $e->id)->first()->status);

        $leave = $this->leave($c, $e, true, 'pending');
        $this->assertEquals('absent', Attendance::where('employee_id', $e->id)->first()->status);

        $leave->update(['status' => 'approved']);
        $this->assertEquals('leave', Attendance::where('employee_id', $e->id)->first()->status);

        $leave->update(['status' => 'rejected']);
        $this->assertEquals('absent', Attendance::where('employee_id', $e->id)->first()->status);
    }

    public function test_leave_does_not_override_a_day_the_employee_actually_worked(): void
    {
        $c = $this->company();
        $e = $this->employee($c, $this->shift($c));
        $this->punch($c, $e, '2026-10-05 09:00:00', 'in');
        $this->punch($c, $e, '2026-10-05 17:00:00', 'out');
        app(AttendanceEngineService::class)->processDaily('2026-10-05', $c->id);

        $this->leave($c, $e, true);
        $this->assertEquals('present', Attendance::where('employee_id', $e->id)->first()->status);
    }

    // ---------- attendance:sync ----------

    private function fakeZk(array $logsByIp): void
    {
        $this->app->bind(ZKTecoService::class, fn () => new class($logsByIp) extends ZKTecoService {
            private string $ip = '';

            public function __construct(private array $logsByIp)
            {
            }

            public function connect($ip, $port = 4370)
            {
                $this->ip = $ip;

                return array_key_exists($ip, $this->logsByIp) && $this->logsByIp[$ip] !== null;
            }

            public function getAttendanceLogs()
            {
                return $this->logsByIp[$this->ip];
            }

            public function disconnect()
            {
            }
        });
    }

    public function test_sync_command_covers_all_active_devices_and_skips_expired_company(): void
    {
        $a = $this->company(['subscription_end' => now()->addMonth()->toDateString()]);
        $b = $this->company();
        $expired = $this->company(['subscription_end' => now()->subDays(30)->toDateString()]);
        $ea = $this->employee($a, $this->shift($a), ['biometric_code' => '7']);
        $eb = $this->employee($b, $this->shift($b), ['biometric_code' => '7']);
        $this->employee($expired, $this->shift($expired), ['biometric_code' => '7']);
        $devA = Device::forceCreate(['company_id' => $a->id, 'ip_address' => '10.0.0.1', 'port' => 4370, 'status' => true]);
        $devB = Device::forceCreate(['company_id' => $b->id, 'ip_address' => '10.0.0.2', 'port' => 4370, 'status' => true]);
        $devX = Device::forceCreate(['company_id' => $expired->id, 'ip_address' => '10.0.0.3', 'port' => 4370, 'status' => true]);
        $off = Device::forceCreate(['company_id' => $a->id, 'ip_address' => '10.0.0.4', 'port' => 4370, 'status' => false]);

        $d = now()->subDay()->toDateString();
        $log = fn (string $time) => ['id' => 7, 'timestamp' => "$d $time", 'type' => 0];
        $this->fakeZk([
            '10.0.0.1' => [$log('09:00:00'), $log('17:00:00')],
            '10.0.0.2' => [$log('09:10:00'), $log('17:00:00'), ['id' => 7, 'timestamp' => now()->subDays(40)->toDateTimeString(), 'type' => 0]],
            '10.0.0.3' => [$log('09:00:00')],
        ]);

        $this->artisan('attendance:sync')->assertSuccessful();

        // same punch code 7 in two companies, both imported separately
        $this->assertEquals(2, FingerprintLog::where('company_id', $a->id)->count());
        $this->assertEquals(2, FingerprintLog::where('company_id', $b->id)->count(), 'old punch (40 days) must be ignored');
        $this->assertEquals(0, FingerprintLog::where('company_id', $expired->id)->count());
        $this->assertEquals('present', Attendance::where('employee_id', $ea->id)->first()->status);
        $this->assertEquals('late', Attendance::where('employee_id', $eb->id)->first()->status);
        $this->assertEquals('ok', $devA->fresh()->last_sync_status);
        $this->assertEquals('skipped', $devX->fresh()->last_sync_status);
        $this->assertNull($off->fresh()->last_synced_at);

        // idempotent
        $this->artisan('attendance:sync')->assertSuccessful();
        $this->assertEquals(2, FingerprintLog::where('company_id', $a->id)->count());
    }

    public function test_sync_command_records_unreachable_device_and_continues(): void
    {
        $a = $this->company();
        $this->employee($a, $this->shift($a), ['biometric_code' => '7']);
        $bad = Device::forceCreate(['company_id' => $a->id, 'ip_address' => '10.9.9.9', 'port' => 4370, 'status' => true]);
        $good = Device::forceCreate(['company_id' => $a->id, 'ip_address' => '10.0.0.1', 'port' => 4370, 'status' => true]);
        $this->fakeZk(['10.9.9.9' => null, '10.0.0.1' => [['id' => 7, 'timestamp' => now()->subDay()->toDateString().' 09:00:00', 'type' => 0]]]);

        $this->artisan('attendance:sync')->assertSuccessful();

        $this->assertEquals('failed', $bad->fresh()->last_sync_status);
        $this->assertEquals('ok', $good->fresh()->last_sync_status);
    }

    public function test_sync_is_scheduled_every_five_minutes(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($e) => str_contains((string) $e->command, 'attendance:sync'));

        $this->assertCount(1, $events);
        $this->assertEquals('*/5 * * * *', $events->first()->expression);
    }

    // ---------- timezone + subscription ----------

    public function test_app_timezone_is_cairo(): void
    {
        $this->assertEquals('Africa/Cairo', config('app.timezone'));
        $this->assertEquals('Africa/Cairo', now()->timezoneName);
    }

    public function test_expired_subscription_blocks_company_users_after_grace_days(): void
    {
        $grace = (int) config('hr.subscription_grace_days');
        $none = $this->company(['subscription_end' => null]);
        $future = $this->company(['subscription_end' => now()->addDays(5)->toDateString()]);
        $inGrace = $this->company(['subscription_end' => now()->subDays($grace)->toDateString()]);
        $expired = $this->company(['subscription_end' => now()->subDays($grace + 1)->toDateString()]);

        foreach ([$none, $future, $inGrace] as $c) {
            $this->assertTrue($c->isSubscriptionValid());
            $this->assertNull($this->userWithRole($c, 'المدير')->panelAccessDeniedMessage(), 'should still have access');
        }

        $this->assertFalse($expired->isSubscriptionValid());
        $message = $this->userWithRole($expired, 'المدير')->panelAccessDeniedMessage();
        $this->assertStringContainsString('انتهى اشتراك', $message);

        $super = User::forceCreate(['name' => 's', 'email' => 's@x.test', 'password' => 'x', 'role' => 'super_admin', 'status' => true]);
        $super->assignRole('super_admin');
        $this->assertNull($super->panelAccessDeniedMessage());
    }

    public function test_logged_in_user_of_expired_company_is_kicked_out_on_next_request(): void
    {
        $active = $this->company(['subscription_end' => now()->addDays(10)->toDateString()]);
        $expired = $this->company(['subscription_end' => now()->subDays(30)->toDateString()]);

        $this->actingAs($this->userWithRole($active, 'المدير'))->get('/admin')->assertOk();
        $this->actingAs($this->userWithRole($expired, 'المدير'))->get('/admin')->assertRedirect();
        $this->assertGuest();
    }
}
