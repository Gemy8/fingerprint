<?php

namespace Tests\Feature;

use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\Shift;
use App\Models\User;
use App\Support\EmployeeShiftSummary;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeesListUiTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday
        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function company(string $name = 'C'): Company
    {
        $this->n++;

        return Company::forceCreate(['name' => $name, 'slug' => 'c'.$this->n, 'status' => true]);
    }

    private function shift(Company $c, string $name): Shift
    {
        return Shift::forceCreate([
            'company_id' => $c->id, 'name' => $name, 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'late_after' => 0,
            'working_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
        ]);
    }

    private function employee(Company $c, Shift $main, string $name = 'Emp', array $extra = []): Employee
    {
        $this->n++;

        return Employee::forceCreate(array_merge([
            'company_id' => $c->id, 'shift_id' => $main->id, 'name' => $name,
            'employee_code' => 'E'.$this->n, 'biometric_code' => 'B'.$this->n, 'status' => true,
        ], $extra));
    }

    private function dated(Employee $e, Shift $s, string $start, ?string $end): EmployeeShiftSchedule
    {
        return EmployeeShiftSchedule::create([
            'employee_id' => $e->id, 'shift_id' => $s->id, 'start_date' => $start, 'end_date' => $end,
            // real schema: days is NOT NULL, dated rows store an empty list
            'days' => [],
        ]);
    }

    private function weekly(Employee $e, Shift $s, array $days): EmployeeShiftSchedule
    {
        return EmployeeShiftSchedule::create(['employee_id' => $e->id, 'shift_id' => $s->id, 'days' => $days]);
    }

    private function fresh(Employee $e): Employee
    {
        return Employee::with(['shift', 'shifts', 'shiftSchedules.shift'])->find($e->id);
    }

    // ---- shifts column text -------------------------------------------------

    public function test_open_ended_row_is_shown_as_open_not_as_a_single_day(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);
        $this->dated($e, $night, '2026-11-01', null);

        $this->assertSame(['المسائية: من 2026/11/01 - مفتوحة'], EmployeeShiftSummary::lines($this->fresh($e)));
    }

    public function test_consecutive_dates_of_the_same_shift_become_one_range(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);

        foreach (range(1, 15) as $day) {
            $d = sprintf('2026-11-%02d', $day);
            $this->dated($e, $night, $d, $d);
        }

        $this->assertSame(['المسائية: 2026/11/01 - 2026/11/15'], EmployeeShiftSummary::lines($this->fresh($e)));
    }

    public function test_gap_or_different_shift_breaks_the_range(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);

        $this->dated($e, $night, '2026-11-01', '2026-11-02');
        $this->dated($e, $night, '2026-11-03', '2026-11-04'); // continues
        $this->dated($e, $night, '2026-11-10', '2026-11-10'); // gap
        $this->dated($e, $main, '2026-11-11', '2026-11-12'); // other shift right after

        $this->assertSame([
            'المسائية: 2026/11/01 - 2026/11/04',
            'المسائية: 2026/11/10',
            'الصباحية: 2026/11/11 - 2026/11/12',
        ], EmployeeShiftSummary::lines($this->fresh($e)));
    }

    public function test_rows_are_sorted_by_date_and_open_ended_after_range_stays_open(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);

        $this->dated($e, $night, '2026-11-05', null);
        $this->dated($e, $night, '2026-11-01', '2026-11-04');

        $this->assertSame(['المسائية: من 2026/11/01 - مفتوحة'], EmployeeShiftSummary::lines($this->fresh($e)));
    }

    public function test_weekly_rows_and_legacy_shifts_text(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');

        $weekly = $this->employee($c, $main, 'W');
        $this->weekly($weekly, $night, ['saturday', 'sunday']);
        $this->assertSame(['المسائية: السبت، الأحد'], EmployeeShiftSummary::lines($this->fresh($weekly)));

        $legacy = $this->employee($c, $main, 'L');
        $this->assertSame(['الصباحية'], EmployeeShiftSummary::lines($this->fresh($legacy)));

        $none = Employee::forceCreate(['company_id' => $c->id, 'name' => 'N', 'employee_code' => 'N1', 'biometric_code' => 'NB1', 'status' => true]);
        $this->assertSame(['بدون'], EmployeeShiftSummary::lines($this->fresh($none)));
    }

    // ---- today's shift ------------------------------------------------------

    public function test_today_shift_for_each_kind_of_employee(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');

        // Dated row covering today (2026-11-24).
        $a = $this->employee($c, $main, 'A');
        $this->dated($a, $night, '2026-11-20', '2026-11-30');
        $this->assertSame('المسائية', EmployeeShiftSummary::shiftNameForDate($this->fresh($a)));

        // Open-ended row that started before today.
        $b = $this->employee($c, $main, 'B');
        $this->dated($b, $night, '2026-11-01', null);
        $this->assertSame('المسائية', EmployeeShiftSummary::shiftNameForDate($this->fresh($b)));

        // Only dated rows, today is a gap: main shift.
        $d = $this->employee($c, $main, 'D');
        $this->dated($d, $night, '2026-12-01', '2026-12-05');
        $this->assertSame('الصباحية', EmployeeShiftSummary::shiftNameForDate($this->fresh($d)));

        // Weekly rows without today (Tuesday): off day.
        $w = $this->employee($c, $main, 'W');
        $this->weekly($w, $night, ['saturday']);
        $this->assertSame('إجازة', EmployeeShiftSummary::shiftNameForDate($this->fresh($w)));

        // Weekly row that includes Tuesday.
        $w2 = $this->employee($c, $main, 'W2');
        $this->weekly($w2, $night, ['tuesday']);
        $this->assertSame('المسائية', EmployeeShiftSummary::shiftNameForDate($this->fresh($w2)));

        // No schedules: main shift.
        $l = $this->employee($c, $main, 'L');
        $this->assertSame('الصباحية', EmployeeShiftSummary::shiftNameForDate($this->fresh($l)));

        // A specific date can be asked for.
        $this->assertSame('المسائية', EmployeeShiftSummary::shiftNameForDate($this->fresh($d), '2026-12-02'));
    }

    // ---- the Filament list page --------------------------------------------

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'x', 'role' => 'super_admin', 'status' => true]);
        $admin->assignRole('super_admin');

        return $admin;
    }

    public function test_list_page_shows_today_shift_and_open_ended_text(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main, 'Ahmed');
        $this->dated($e, $night, '2026-11-01', null);

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$e])
            ->assertTableColumnExists('today_shift')
            ->assertTableColumnStateSet('today_shift', 'المسائية', $e)
            ->assertSee('وردية اليوم')
            ->assertSee('مفتوحة');
    }

    public function test_filters_by_status_company_department_and_shift(): void
    {
        $c1 = $this->company('شركة 1');
        $c2 = $this->company('شركة 2');
        $s1 = $this->shift($c1, 'صباحي');
        $s2 = $this->shift($c1, 'مسائي');
        $s3 = $this->shift($c2, 'ليلي');
        $dep1 = Department::forceCreate(['company_id' => $c1->id, 'name' => 'مبيعات']);
        $dep2 = Department::forceCreate(['company_id' => $c1->id, 'name' => 'حسابات']);

        $active = $this->employee($c1, $s1, 'Active', ['department_id' => $dep1->id]);
        $inactive = $this->employee($c1, $s1, 'Inactive', ['department_id' => $dep2->id, 'status' => false]);
        $viaSchedule = $this->employee($c1, $s1, 'ViaSchedule', ['department_id' => $dep2->id]);
        $this->dated($viaSchedule, $s2, '2026-11-01', null);
        $viaPivot = $this->employee($c1, $s1, 'ViaPivot');
        $viaPivot->shifts()->attach($s2->id);
        $other = $this->employee($c2, $s3, 'OtherCompany');

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');

        $all = [$active, $inactive, $viaSchedule, $viaPivot, $other];

        Livewire::test(ListEmployees::class)->assertCanSeeTableRecords($all);

        Livewire::test(ListEmployees::class)
            ->filterTable('status', false)
            ->assertCanSeeTableRecords([$inactive])
            ->assertCanNotSeeTableRecords([$active, $viaSchedule, $viaPivot, $other]);

        Livewire::test(ListEmployees::class)
            ->filterTable('status', true)
            ->assertCanSeeTableRecords([$active, $viaSchedule, $viaPivot, $other])
            ->assertCanNotSeeTableRecords([$inactive]);

        Livewire::test(ListEmployees::class)
            ->filterTable('company_id', $c2->id)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$active, $inactive, $viaSchedule, $viaPivot]);

        Livewire::test(ListEmployees::class)
            ->filterTable('department_id', $dep2->id)
            ->assertCanSeeTableRecords([$inactive, $viaSchedule])
            ->assertCanNotSeeTableRecords([$active, $viaPivot, $other]);

        // Shift filter matches the main shift, extra shifts and scheduled shifts.
        Livewire::test(ListEmployees::class)
            ->filterTable('shift', [$s2->id])
            ->assertCanSeeTableRecords([$viaSchedule, $viaPivot])
            ->assertCanNotSeeTableRecords([$active, $inactive, $other]);

        Livewire::test(ListEmployees::class)
            ->filterTable('shift', [$s3->id])
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$active, $viaSchedule, $viaPivot]);
    }

    // ---- one-line abbreviated summary ----------------------------------------

    public function test_one_line_summary_is_abbreviated(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);

        $this->dated($e, $night, '2026-11-01', null);
        $this->assertSame('المسائية: من 1/11 - مفتوحة', EmployeeShiftSummary::line($this->fresh($e)));

        $ranged = $this->employee($c, $main, 'R');
        foreach (range(1, 15) as $day) {
            $d = sprintf('2026-11-%02d', $day);
            $this->dated($ranged, $night, $d, $d);
        }
        $this->assertSame('المسائية: 1/11 - 15/11', EmployeeShiftSummary::line($this->fresh($ranged)));

        $mixed = $this->employee($c, $main, 'M');
        $this->dated($mixed, $night, '2026-11-01', '2026-11-04');
        $this->dated($mixed, $night, '2026-11-10', '2026-11-10');
        $this->dated($mixed, $main, '2026-11-11', '2026-11-12');
        $this->assertSame(
            'المسائية: 1/11 - 4/11 • المسائية: 10/11 • الصباحية: 11/11 - 12/11',
            EmployeeShiftSummary::line($this->fresh($mixed))
        );
    }

    public function test_one_line_summary_keeps_the_year_outside_the_current_year(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main);

        $this->dated($e, $night, '2027-01-05', '2027-01-10');
        $this->assertSame('المسائية: 5/1/2027 - 10/1/2027', EmployeeShiftSummary::line($this->fresh($e)));
    }

    public function test_one_line_summary_compresses_weekly_days(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');

        $full = $this->employee($c, $main, 'F');
        $this->weekly($full, $night, ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday']);
        $this->assertSame('المسائية: السبت - الخميس', EmployeeShiftSummary::line($this->fresh($full)));

        $split = $this->employee($c, $main, 'S');
        $this->weekly($split, $night, ['saturday', 'monday']);
        $this->assertSame('المسائية: السبت، الاثنين', EmployeeShiftSummary::line($this->fresh($split)));

        $legacy = $this->employee($c, $main, 'L');
        $this->assertSame('الصباحية', EmployeeShiftSummary::line($this->fresh($legacy)));

        $none = Employee::forceCreate(['company_id' => $c->id, 'name' => 'N', 'employee_code' => 'N1', 'biometric_code' => 'NB1', 'status' => true]);
        $this->assertSame('بدون', EmployeeShiftSummary::line($this->fresh($none)));
    }

    public function test_list_page_shifts_column_is_one_abbreviated_line(): void
    {
        $c = $this->company();
        $main = $this->shift($c, 'الصباحية');
        $night = $this->shift($c, 'المسائية');
        $e = $this->employee($c, $main, 'Ahmed');
        $this->dated($e, $night, '2026-11-01', null);

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$e])
            ->assertTableColumnStateSet('shifts_display', 'المسائية: من 1/11 - مفتوحة', $e);
    }

    public function test_hover_colour_is_calm_grey_not_orange(): void
    {
        $css = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));

        $this->assertStringContainsString('243, 244, 246', $css);
        $this->assertStringContainsString('55, 65, 81', $css);
        $this->assertStringNotContainsString('255, 237, 213', $css);
        $this->assertStringNotContainsString('67, 40, 24', $css);
    }

    // ---- row hover colour ---------------------------------------------------

    public function test_panel_css_gives_rows_a_visible_hover_colour(): void
    {
        $css = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));

        preg_match('/\.fi-ta-table tbody tr:hover td,\s*\.fi-ta-table tbody tr:hover th\s*\{(.*?)\}/s', $css, $light);
        preg_match('/\.dark \.fi-ta-table tbody tr:hover td,\s*\.dark \.fi-ta-table tbody tr:hover th\s*\{(.*?)\}/s', $css, $dark);

        $this->assertNotEmpty($light, 'light hover rule is missing');
        $this->assertNotEmpty($dark, 'dark hover rule is missing');
        $this->assertStringNotContainsString('inherit', $light[1]);
        $this->assertStringNotContainsString('inherit', $dark[1]);
        $this->assertStringContainsString('background-color', $light[1]);
        $this->assertStringContainsString('background-color', $dark[1]);
    }
}
