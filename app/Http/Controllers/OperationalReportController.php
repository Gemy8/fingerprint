<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceDailyReportExport;
use App\Exports\DepartmentCostReportExport;
use App\Exports\LoanSummaryReportExport;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Services\AttendanceDailyReportService;
use App\Services\DepartmentCostReportService;
use App\Services\LoanSummaryReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class OperationalReportController extends Controller
{
    public function attendancePrint(Request $request, AttendanceDailyReportService $reportService)
    {
        $this->authorizeByPermission('attendance.view');

        $company = Company::query()->findOrFail((int) $request->integer('company_id'));
        $filters = $this->attendanceFilters($request, $company->id);
        $rows = $reportService->rows($filters);
        $summary = $reportService->summary($rows);

        return view('reports.attendance-daily-report', [
            'company' => $company,
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
            'reportService' => $reportService,
            'mode' => (string) $request->query('mode', 'print'),
        ]);
    }

    public function attendanceExcel(Request $request, AttendanceDailyReportService $reportService)
    {
        $this->authorizeByPermission('attendance.view');

        $company = Company::query()->findOrFail((int) $request->integer('company_id'));
        $filters = $this->attendanceFilters($request, $company->id);
        $rows = $reportService->rows($filters);
        $summary = $reportService->summary($rows);
        $periodLabel = $reportService->periodLabel($filters);

        return Excel::download(
            new AttendanceDailyReportExport($company->name, $periodLabel, $rows, $summary, $reportService),
            sprintf('attendance-report-%s-%s.xlsx', $company->id, now()->format('Y-m-d-His'))
        );
    }

    public function loansPrint(Request $request, LoanSummaryReportService $reportService)
    {
        $this->authorizeByPermission('loans.manage');

        $company = Company::query()->findOrFail((int) $request->integer('company_id'));
        $filters = $this->loanFilters($request, $company->id);
        $rows = $reportService->rows($filters);
        $summary = $reportService->summary($rows);

        return view('reports.loan-summary-report', [
            'company' => $company,
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
            'mode' => (string) $request->query('mode', 'print'),
        ]);
    }

    public function loansExcel(Request $request, LoanSummaryReportService $reportService)
    {
        $this->authorizeByPermission('loans.manage');

        $company = Company::query()->findOrFail((int) $request->integer('company_id'));
        $filters = $this->loanFilters($request, $company->id);
        $rows = $reportService->rows($filters);
        $summary = $reportService->summary($rows);
        $asOfDate = Carbon::parse($filters['as_of_date']);

        return Excel::download(
            new LoanSummaryReportExport($company->name, $asOfDate, $rows, $summary),
            sprintf('loan-report-%s-%s.xlsx', $company->id, $asOfDate->format('Y-m-d'))
        );
    }

    public function departmentsPrint(Request $request, PayrollRun $run, DepartmentCostReportService $reportService)
    {
        $this->authorizeByPermission('payroll.view');

        $run->loadMissing(['company', 'items.employee.department']);

        $rows = $reportService->rows($run);
        $summary = $reportService->summary($rows);

        return view('reports.department-cost-report', [
            'run' => $run,
            'rows' => $rows,
            'summary' => $summary,
            'mode' => (string) $request->query('mode', 'print'),
        ]);
    }

    public function departmentsExcel(Request $request, PayrollRun $run, DepartmentCostReportService $reportService)
    {
        $this->authorizeByPermission('payroll.view');

        $run->loadMissing(['company', 'items.employee.department']);
        $rows = $reportService->rows($run);
        $summary = $reportService->summary($rows);

        return Excel::download(
            new DepartmentCostReportExport($run, $rows, $summary),
            sprintf('department-cost-%s-%s.xlsx', $run->company_id, $run->period)
        );
    }

    private function authorizeByPermission(string $permission): void
    {
        abort_unless(auth()->check(), 403);
        abort_unless(
            auth()->user()?->hasRole('super_admin') || auth()->user()?->can($permission),
            403
        );
    }

    private function attendanceFilters(Request $request, int $companyId): array
    {
        return [
            'company_id' => $companyId,
            'report_type' => (string) $request->query('report_type', 'daily'),
            'work_date' => (string) $request->query('work_date', now()->toDateString()),
            'period_start' => (string) $request->query('period_start', now()->toDateString()),
            'period_end' => (string) $request->query('period_end', now()->toDateString()),
            'department_id' => (int) $request->integer('department_id'),
            'shift_id' => (int) $request->integer('shift_id'),
            'status' => trim((string) $request->query('status', '')),
            'employee_query' => trim((string) $request->query('employee_query', '')),
            'exceptions_only' => filter_var($request->query('exceptions_only', false), FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function loanFilters(Request $request, int $companyId): array
    {
        return [
            'company_id' => $companyId,
            'department_id' => (int) $request->integer('department_id'),
            'employee_query' => trim((string) $request->query('employee_query', '')),
            'as_of_date' => (string) $request->query('as_of_date', now()->toDateString()),
            'active_only' => filter_var($request->query('active_only', true), FILTER_VALIDATE_BOOLEAN),
        ];
    }
}
