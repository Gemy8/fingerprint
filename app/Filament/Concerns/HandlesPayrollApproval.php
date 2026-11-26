<?php

namespace App\Filament\Concerns;

use App\Exceptions\PayrollStateException;
use App\Models\PayrollRun;
use App\Services\PayrollApprovalService;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Approve / mark paid / reopen actions for the payroll run held in $this->run.
 */
trait HandlesPayrollApproval
{
    public function canApprovePayroll(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->hasRole('super_admin') || $user->can('payroll.approve')));
    }

    public function canReopenPayroll(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->hasRole('super_admin') || $user->can('payroll.reopen')));
    }

    public function approveRun(): void
    {
        $this->payrollTransition('approve', 'تم اعتماد كشف المرتبات');
    }

    public function markRunPaid(): void
    {
        $this->payrollTransition('markPaid', 'تم تسجيل الصرف');
    }

    public function reopenRun(): void
    {
        $this->payrollTransition('reopen', 'تمت إعادة فتح الكشف كمسودة');
    }

    private function payrollTransition(string $method, string $successTitle): void
    {
        abort_unless($this->run, 404);

        try {
            $this->run = app(PayrollApprovalService::class)->{$method}($this->run, auth()->user());
        } catch (AuthorizationException $e) {
            Notification::make()->title('غير مسموح')->body($e->getMessage())->danger()->send();

            return;
        } catch (PayrollStateException $e) {
            Notification::make()->title('لا يمكن تنفيذ الإجراء')->body($e->getMessage())->warning()->send();

            return;
        }

        $this->run = PayrollRun::query()
            ->with(['company', 'items.employee.department', 'items.employee.shift', 'items.employee.shifts'])
            ->findOrFail($this->run->id);

        Notification::make()->title($successTitle)->success()->send();
    }
}
