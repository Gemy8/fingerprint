<?php

use App\Exports\EmployeeImportTemplateExport;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\EmployeeAccountsPrintController;
use App\Http\Controllers\OperationalReportController;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

Route::get('/', function () {
    return view('/welcome');
});

Route::get('/login', fn () => redirect()->route('filament.admin.auth.login'))->name('login');

Route::middleware(['auth'])->group(function (): void {
    // نسخة طباعة مستقلة لبيانات حسابات الموظفين (بدون تخطيط لوحة الإدارة).
    Route::get('/admin/employee-accounts/print', [EmployeeAccountsPrintController::class, 'show'])
        ->name('employee-accounts.print');

    Route::get('/employees/import-template', function () {
        return Excel::download(new EmployeeImportTemplateExport(), 'employee-import-template.xlsx');
    })->name('employees.import-template');

    Route::get('/reports/payroll/{run}/print', [PayrollReportController::class, 'print'])
        ->name('payroll-reports.print');
    Route::get('/reports/payroll/{run}/excel', [PayrollReportController::class, 'excel'])
        ->name('payroll-reports.excel');

    // كشف الراتب الرسمي (PDF من خلال طباعة المتصفح): لموظف واحد أو لكل موظفي الكشف.
    Route::get('/reports/payroll/{run}/payslips', [PayslipController::class, 'bulk'])
        ->name('payroll-payslips.bulk');
    Route::get('/reports/payroll/{run}/payslip/{item}', [PayslipController::class, 'single'])
        ->name('payroll-payslips.single');

    Route::get('/reports/attendance/print', [OperationalReportController::class, 'attendancePrint'])
        ->name('attendance-reports.print');
    Route::get('/reports/attendance/excel', [OperationalReportController::class, 'attendanceExcel'])
        ->name('attendance-reports.excel');
    Route::get('/reports/loans/print', [OperationalReportController::class, 'loansPrint'])
        ->name('loan-reports.print');
    Route::get('/reports/loans/excel', [OperationalReportController::class, 'loansExcel'])
        ->name('loan-reports.excel');
    Route::get('/reports/departments/{run}/print', [OperationalReportController::class, 'departmentsPrint'])
        ->name('department-cost-reports.print');
    Route::get('/reports/departments/{run}/excel', [OperationalReportController::class, 'departmentsExcel'])
        ->name('department-cost-reports.excel');
});
