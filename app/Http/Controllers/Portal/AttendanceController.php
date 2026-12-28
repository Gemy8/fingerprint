<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\EmployeeAccount;
use App\Models\FingerprintLog;
use App\Models\PendingLocationPunch;
use App\Services\LocationPunchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        /** @var EmployeeAccount $account */
        $account = Auth::guard('employee')->user();
        $employee = $account->employee;
        $service = app(LocationPunchService::class);
        $today = $service->now()->startOfDay();

        abort_if($employee === null, 403, 'هذا الحساب غير مرتبط بموظف.');

        $codes = array_values(array_filter([$employee->biometric_code, $employee->employee_code]));

        // البوابة بتقرأ من سجل الحضور والانصراف بس (نفس اللى المدير شايفه).
        // البصمات الخام مش بتتعرض هنا؛ بنستخدمها بس لمعرفة إن فيه بصمات لسه ما اتحسبتش.
        $hasPunchesToday = $codes !== [] && FingerprintLog::query()
            ->withoutGlobalScopes()
            ->where('company_id', $employee->company_id)
            ->whereIn('punch_code', $codes)
            ->whereBetween('punch_time', [$today, $today->copy()->addDay()])
            ->exists();

        $pendingPunches = PendingLocationPunch::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->where('status', PendingLocationPunch::STATUS_PENDING)
            ->whereBetween('punch_time', [$today, $today->copy()->addDay()])
            ->orderBy('punch_time')
            ->get();

        // سجل اليوم في جدول الحضور هو مصدر حالة البوابة، عشان يطابق شاشة الحضور والانصراف.
        // البصمات الخام تفضل مرجع إعادة الحساب: المزامنة بتبني اليوم منها لو السجل اتمسح.
        $dayRows = Attendance::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$today->copy()->subDay()->toDateString(), $today->toDateString()])
            ->orderByDesc('work_date')
            ->get();

        $todayRow = $dayRows->first(
            fn (Attendance $row): bool => $row->work_date !== null && $row->work_date->isSameDay($today)
        );

        $openRow = $dayRows->first(function (Attendance $row) use ($today): bool {
            if ($row->check_in_time === null || $row->check_out_time !== null) {
                return false;
            }

            if ($row->work_date !== null && $row->work_date->isSameDay($today)) {
                return true;
            }

            // وردية ليلية بدأت امبارح ولسه مفتوحة من غير بصمة انصراف.
            return (bool) $row->is_overnight
                && $row->check_in_time->greaterThan($today->copy()->subHours(16));
        });

        if ($openRow !== null) {
            $state = 'in';
            $nextAction = LocationPunchService::DIRECTION_OUT;
        } elseif ($todayRow !== null && $todayRow->check_out_time !== null) {
            $state = 'done';
            $nextAction = LocationPunchService::DIRECTION_IN;
        } else {
            $state = 'none';
            $nextAction = LocationPunchService::DIRECTION_IN;
        }

        // بصمات اتسجلت النهاردة لكن اليوم نفسه مش محسوب في سجل الحضور.
        $unaccountedPunches = $todayRow === null && $hasPunchesToday;

        $recentDays = Attendance::query()
            ->withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->orderByDesc('work_date')
            ->limit(14)
            ->get();

        return view('portal.home', [
            'account' => $account,
            'employee' => $employee,
            'company' => $employee->company,
            'pendingPunches' => $pendingPunches,
            'nextAction' => $nextAction,
            'state' => $state,
            'todayRow' => $todayRow,
            'unaccountedPunches' => $unaccountedPunches,
            'recentDays' => $recentDays,
            'statusLabels' => self::statusLabels(),
            'statusColors' => self::statusColors(),
            'locations' => $service->allowedLocations($employee),
            'flashStatus' => session('status'),
            'flashError' => session('error'),
        ]);
    }

    public function punch(Request $request): JsonResponse|RedirectResponse
    {
        /** @var EmployeeAccount $account */
        $account = Auth::guard('employee')->user();

        $data = $request->validate([
            'direction' => ['required', 'in:in,out'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ], [
            'direction.required' => 'برجاء تحديد نوع البصمة.',
            'direction.in' => 'نوع البصمة غير صحيح.',
        ]);

        $result = app(LocationPunchService::class)->record(
            $account,
            (string) $data['direction'],
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
            isset($data['accuracy']) ? (float) $data['accuracy'] : null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['status'] !== 'error',
                'result' => $result['status'],
                'message' => $result['message'],
            ]);
        }

        return redirect()
            ->route('portal.home')
            ->with($result['status'] === 'error' ? 'error' : 'status', $result['message']);
    }

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            'present' => 'حاضر',
            'absent' => 'غائب',
            'late' => 'متأخر',
            'missing_check_in' => 'لا توجد بصمة دخول',
            'missing_check_out' => 'لا توجد بصمة خروج',
            'wrong_shift' => 'وردية مختلفة',
            'early_leave' => 'انصراف مبكر',
            'holiday' => 'عطلة رسمية',
            'off_day' => 'يوم راحة',
            'overtime' => 'إضافي',
            'leave' => 'إجازة',
            'rejected_leave' => 'إجازة مرفوضة',
        ];
    }

    /** @return array<string, string> */
    public static function statusColors(): array
    {
        return [
            'present' => 'ok',
            'absent' => 'danger',
            'late' => 'warn',
            'missing_check_in' => 'warn',
            'missing_check_out' => 'warn',
            'wrong_shift' => 'warn',
            'early_leave' => 'warn',
            'holiday' => 'muted',
            'off_day' => 'muted',
            'overtime' => 'info',
            'leave' => 'info',
            'rejected_leave' => 'danger',
        ];
    }
}

