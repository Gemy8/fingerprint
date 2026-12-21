<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\PayrollReportService;
use Illuminate\Http\Request;

/**
 * كشف الراتب الرسمي (Payslip) لموظف واحد أو لكل موظفي الكشف.
 * الصفحة تُفتح مستقلة بدون تخطيط لوحة الإدارة، و«حفظ PDF» يتم من خلال طباعة المتصفح
 * حتى تظهر الحروف العربية بشكل صحيح بدون مكتبات PDF إضافية.
 */
class PayslipController extends Controller
{
    public function single(Request $request, PayrollRun $run, PayrollItem $item)
    {
        $this->authorizeAccess();

        abort_unless((int) $item->payroll_run_id === (int) $run->id, 404);

        $run->loadMissing(['company', 'items.employee.department', 'items.employee.shift']);
        $item->loadMissing(['employee.department', 'employee.shift']);

        return view('reports.payslip', [
            'run' => $run,
            'items' => collect([$item]),
            'filters' => [],
            'mode' => (string) $request->query('mode', 'view'),
        ]);
    }

    public function bulk(Request $request, PayrollRun $run, PayrollReportService $reportService)
    {
        $this->authorizeAccess();

        $run->loadMissing(['company', 'items.employee.department', 'items.employee.shift', 'items.employee.shifts']);

        $filters = [
            'department_id' => (int) $request->integer('department_id'),
            'shift_id' => (int) $request->integer('shift_id'),
            'employee_query' => trim((string) $request->query('employee_query', '')),
        ];

        $items = $reportService->filterRunItems($run, $filters)
            ->sortBy(fn (PayrollItem $item) => (string) $item->employee?->employee_code)
            ->values();

        return view('reports.payslip', [
            'run' => $run,
            'items' => $items,
            'filters' => $filters,
            'mode' => (string) $request->query('mode', 'view'),
        ]);
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->check(), 403);
        abort_unless(
            auth()->user()?->hasRole('super_admin') || auth()->user()?->can('payroll.view'),
            403
        );
    }
}
