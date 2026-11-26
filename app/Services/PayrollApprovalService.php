<?php

namespace App\Services;

use App\Exceptions\PayrollStateException;
use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Payroll status workflow:  draft -> approved -> paid
 *                           approved -> draft (reopen, only before payment)
 *
 * - draft: can be recalculated freely; loan installments in it are NOT counted yet.
 * - approved: locked. Its loan installments now count as deducted.
 * - paid: locked for good (cannot be reopened).
 */
class PayrollApprovalService
{
    public function approve(PayrollRun $run, User $user): PayrollRun
    {
        $this->authorize($run, $user, 'payroll.approve');

        return DB::transaction(function () use ($run, $user): PayrollRun {
            $run = $this->fresh($run);

            if ($run->status !== PayrollRun::STATUS_DRAFT) {
                throw new PayrollStateException('لا يمكن اعتماد كشف ليس مسودة.');
            }

            if (! $run->items()->exists()) {
                throw new PayrollStateException('لا يمكن اعتماد كشف فارغ (لا يوجد موظفون).');
            }

            $run->forceFill([
                'status' => PayrollRun::STATUS_APPROVED,
                'approved_by' => $user->id,
                'approved_at' => now(),
            ])->save();

            return $run;
        });
    }

    public function markPaid(PayrollRun $run, User $user): PayrollRun
    {
        $this->authorize($run, $user, 'payroll.approve');

        return DB::transaction(function () use ($run, $user): PayrollRun {
            $run = $this->fresh($run);

            if ($run->status !== PayrollRun::STATUS_APPROVED) {
                throw new PayrollStateException('لا يمكن تسجيل الصرف إلا لكشف معتمد.');
            }

            $run->forceFill([
                'status' => PayrollRun::STATUS_PAID,
                'paid_by' => $user->id,
                'paid_at' => now(),
            ])->save();

            return $run;
        });
    }

    public function reopen(PayrollRun $run, User $user): PayrollRun
    {
        $this->authorize($run, $user, 'payroll.reopen');

        return DB::transaction(function () use ($run, $user): PayrollRun {
            $run = $this->fresh($run);

            if ($run->status === PayrollRun::STATUS_PAID) {
                throw new PayrollStateException('لا يمكن إعادة فتح كشف تم صرفه.');
            }

            if ($run->status !== PayrollRun::STATUS_APPROVED) {
                throw new PayrollStateException('الكشف مسودة بالفعل.');
            }

            $run->forceFill([
                'status' => PayrollRun::STATUS_DRAFT,
                'approved_by' => null,
                'approved_at' => null,
                'reopened_by' => $user->id,
                'reopened_at' => now(),
            ])->save();

            return $run;
        });
    }

    private function fresh(PayrollRun $run): PayrollRun
    {
        return PayrollRun::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($run->id);
    }

    private function authorize(PayrollRun $run, User $user, string $permission): void
    {
        $isSuper = $user->hasRole('super_admin');

        if (! $isSuper && ! $user->can($permission)) {
            throw new AuthorizationException('ليس لديك صلاحية تنفيذ هذا الإجراء.');
        }

        if (! $isSuper && ! in_array((int) $run->company_id, array_map('intval', $user->activeCompanyIds()), true)) {
            throw new AuthorizationException('هذا الكشف يخص شركة أخرى.');
        }
    }
}
