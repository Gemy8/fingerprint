<?php

namespace App\Http\Controllers;

use App\Exports\PayrollReportExport;
use App\Models\PayrollRun;
use App\Services\PayrollReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PayrollReportController extends Controller
{
    public function print(Request $request, PayrollRun $run, PayrollReportService $reportService)
    {
        $this->authorizeAccess();

        $run->loadMissing(['company', 'items.employee.department', 'items.employee.shift']);

        $filters = $this->filtersFromRequest($request);
        $items = $reportService->filterRunItems($run, $filters);
        $summary = $reportService->summarize($items);

        return view('reports.payroll-sheet', [
            'run' => $run,
            'items' => $items,
            'summary' => $summary,
            'filters' => $filters,
            'reportService' => $reportService,
            'mode' => (string) $request->query('mode', 'print'),
        ]);
    }

    public function excel(Request $request, PayrollRun $run, PayrollReportService $reportService)
    {
        $this->authorizeAccess();

        $run->loadMissing(['company', 'items.employee.department', 'items.employee.shift']);

        $filters = $this->filtersFromRequest($request);
        $items = $reportService->filterRunItems($run, $filters);
        $summary = $reportService->summarize($items);

        $fileName = sprintf(
            'payroll-report-%s-%s.xlsx',
            $run->company_id,
            $run->period
        );

        return Excel::download(
            new PayrollReportExport($run, $items, $summary, $reportService),
            $fileName
        );
    }

    private function authorizeAccess(): void
    {
        abort_unless(auth()->check(), 403);
        abort_unless(
            auth()->user()?->hasRole('super_admin') || auth()->user()?->can('payroll.view'),
            403
        );
    }

    private function filtersFromRequest(Request $request): array
    {
        return [
            'department_id' => (int) $request->integer('department_id'),
            'shift_id' => (int) $request->integer('shift_id'),
            'employee_query' => trim((string) $request->query('employee_query', '')),
        ];
    }
}
