<?php

namespace Tests\Feature;

use App\Filament\Pages\PayrollCalculator;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Shift;
use App\Models\User;
use App\Services\PayrollService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Server-side Livewire test of the approval buttons (no browser). */
class PayrollApprovalUiTest extends TestCase
{
    use RefreshDatabase;

    private function setup_(string $role): array
    {
        $this->seed(RolePermissionSeeder::class);
        $c = Company::forceCreate(['name' => 'A', 'slug' => 'a', 'status' => true]);
        $s = Shift::forceCreate(['company_id' => $c->id, 'name' => 'S', 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'late_after' => 0,
            'working_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday']]);
        Employee::forceCreate(['company_id' => $c->id, 'shift_id' => $s->id, 'employee_code' => 'E1', 'biometric_code' => 'B1', 'name' => 'X', 'salary' => 2600]);
        $u = User::forceCreate(['name' => 'u', 'email' => 'u@x.test', 'password' => 'x', 'role' => 'employee', 'company_id' => $c->id, 'status' => true]);
        $u->assignRole($role);
        DB::table('company_user')->insert(['company_id' => $c->id, 'user_id' => $u->id, 'is_active' => true]);
        $run = app(PayrollService::class)->calculate($c, Carbon::parse('2026-10-05'), Carbon::parse('2026-10-05'));

        return [$u, $run];
    }

    public function test_manager_approves_pays_and_sees_status_in_page(): void
    {
        [$u, $run] = $this->setup_('المدير');
        $this->actingAs($u);

        Livewire::test(PayrollCalculator::class)
            ->set('run', $run)
            ->assertSee('حالة الكشف: مسودة')
            ->assertSee('اعتماد الكشف')
            ->call('approveRun')
            ->assertSee('حالة الكشف: معتمد')
            ->assertSee('تسجيل الصرف')
            ->assertSee('إعادة فتح كمسودة')
            ->call('markRunPaid')
            ->assertSee('حالة الكشف: تم الصرف')
            ->assertDontSee('إعادة فتح كمسودة');

        $this->assertEquals('paid', $run->fresh()->status);
    }

    public function test_accountant_sees_no_approve_button_and_call_is_refused(): void
    {
        [$u, $run] = $this->setup_('المحاسب');
        $this->actingAs($u);

        Livewire::test(PayrollCalculator::class)
            ->set('run', $run)
            ->assertSee('حالة الكشف: مسودة')
            ->assertDontSee('اعتماد الكشف')
            ->call('approveRun');

        $this->assertEquals('draft', $run->fresh()->status);
    }

    public function test_calculate_on_locked_period_shows_existing_run_without_changing_it(): void
    {
        [$u, $run] = $this->setup_('المدير');
        $this->actingAs($u);
        $run->update(['status' => 'approved']);

        Livewire::test(PayrollCalculator::class)
            ->set('data.company_id', $run->company_id)
            ->set('data.period_start', '2026-10-05')
            ->set('data.period_end', '2026-10-05')
            ->call('calculate')
            ->assertSee('حالة الكشف: معتمد');

        $this->assertEquals('approved', $run->fresh()->status);
    }
}
