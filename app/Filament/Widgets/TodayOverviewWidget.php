<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use App\Filament\Resources\Shifts\ShiftResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\DashboardInsightsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class TodayOverviewWidget extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.today-overview-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -20;

    public static function canView(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->can('attendance.view') || $user->can('leave.view')));
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $canAttendance = (bool) $user?->can('attendance.view');
        $canLeave = (bool) $user?->can('leave.view');
        $canEmployees = (bool) $user?->can('employees.view');

        $companyId = app(DashboardInsightsService::class)->normalizeFilters($this->pageFilters ?? [])['company_id'];
        $today = now('Africa/Cairo');
        $todayDate = $today->toDateString();

        $rows = Attendance::query()
            ->where('company_id', $companyId)
            ->whereBetween('work_date', [$todayDate, $todayDate])
            ->get(['employee_id', 'status', 'check_in_time', 'late_minutes']);

        $present = $rows->whereNotNull('check_in_time')->pluck('employee_id')->unique()->count();
        $late = $rows->filter(fn ($row): bool => (int) $row->late_minutes > 0)->pluck('employee_id')->unique()->count();
        $absent = $rows->whereIn('status', ['absent'])->pluck('employee_id')->unique()->count();

        $onLeave = LeaveRequest::query()
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->where('leave_type', '!=', 'permission')
            ->where('start_date', '<=', $todayDate)
            ->where('end_date', '>=', $todayDate)
            ->distinct()
            ->count('employee_id');

        $activeEmployees = Employee::query()
            ->where('company_id', $companyId)
            ->where('status', true)
            ->count();

        $pendingLeaves = LeaveRequest::query()
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $shortcuts = [];

        if (AttendanceResource::canViewAny()) {
            $shortcuts[] = ['label' => 'سجل الحضور', 'icon' => 'heroicon-o-cursor-arrow-rays', 'url' => AttendanceResource::getUrl('index')];
        }

        if (AttendanceResource::canCreate()) {
            $shortcuts[] = ['label' => 'إضافة حضور', 'icon' => 'heroicon-o-plus-circle', 'url' => AttendanceResource::getUrl('create')];
        }

        if (EmployeeResource::canViewAny()) {
            $shortcuts[] = ['label' => 'الموظفون', 'icon' => 'heroicon-o-users', 'url' => EmployeeResource::getUrl('index')];
        }

        if (EmployeeResource::canCreate()) {
            $shortcuts[] = ['label' => 'موظف جديد', 'icon' => 'heroicon-o-user-plus', 'url' => EmployeeResource::getUrl('create')];
        }

        if (ShiftResource::canViewAny()) {
            $shortcuts[] = ['label' => 'الورديات', 'icon' => 'heroicon-o-clock', 'url' => ShiftResource::getUrl('index')];
        }

        if (LeaveRequestResource::canViewAny()) {
            $shortcuts[] = ['label' => 'طلبات الإجازات', 'icon' => 'heroicon-o-calendar-days', 'url' => LeaveRequestResource::getUrl('index'), 'badge' => $pendingLeaves];
        }

        $cards = [];

        if ($canAttendance) {
            $cards[] = ['label' => 'حاضرون اليوم', 'value' => $present, 'color' => '13, 148, 136', 'icon' => 'heroicon-o-check-circle'];
            $cards[] = ['label' => 'متأخرون', 'value' => $late, 'color' => '217, 119, 6', 'icon' => 'heroicon-o-clock'];
            $cards[] = ['label' => 'غائبون', 'value' => $absent, 'color' => '225, 29, 72', 'icon' => 'heroicon-o-x-circle'];
        }

        if ($canLeave) {
            $cards[] = ['label' => 'في إجازة', 'value' => $onLeave, 'color' => '79, 70, 229', 'icon' => 'heroicon-o-sun'];
        }

        if ($canAttendance) {
            $cards[] = ['label' => 'لم يسجلوا بعد', 'value' => max(0, $activeEmployees - $present - $onLeave - $absent), 'color' => '100, 116, 139', 'icon' => 'heroicon-o-question-mark-circle'];
        }

        return [
            'dateLabel' => $today->locale('ar')->translatedFormat('l j F Y'),
            'userName' => $user?->name,
            'cards' => $cards,
            'activeEmployees' => $canEmployees ? $activeEmployees : null,
            'shortcuts' => $shortcuts,
        ];
    }
}


