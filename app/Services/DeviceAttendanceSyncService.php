<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Device;
use App\Models\Employee;
use App\Models\FingerprintLog;
use Carbon\Carbon;

class DeviceAttendanceSyncService
{
    public function fetchDeviceLogs(Device $device): array
    {
        $zk = app(ZKTecoService::class);

        if (! $zk->connect($device->ip_address, (int) ($device->port ?: 4370))) {
            return [
                'ok' => false,
                'message' => $zk->lastError() ?: 'تعذر الاتصال بجهاز البصمة.',
            ];
        }

        try {
            $logs = $zk->getAttendanceLogs();

            if ($logs === null) {
                return [
                    'ok' => false,
                    'message' => $zk->lastError() ?: 'تعذر قراءة سجلات الجهاز.',
                ];
            }

            return [
                'ok' => true,
                'logs' => $logs,
            ];
        } finally {
            $zk->disconnect();
        }
    }

    /**
     * استيراد بصمات الجهاز وحساب الحضور.
     *
     * قاعدة الاتجاه الواحد: الجهاز مصدر البصمات بس، والتطبيق مصدر بيانات
     * الموظف والحضور. فالمزامنة عمرها ما بتعدّل بيانات موظف، وعمرها ما بتمسح
     * صف حضور عدّله إنسان بإيده:
     * - اليوم بيتحسب من جديد بس لو وصلت بصمة جديدة فعلًا. إعادة سحب نفس
     *   البصمات مش سبب كافى نمسح تعديلات اتعملت بإيد حد.
     * - ولو وصلت بصمة جديدة في يوم فيه صف اتعدّل بإيد، الصف بيتحفظ وبيرجع
     *   زي ما هو بعد الحساب، وبيتبلّغ عنه في نتيجة المزامنة.
     * - وأكواد البصمات اللي ملهاش موظف بتظهر في نتيجة المزامنة بدل ما تختفي.
     *
     * @param  array<int, array<string, mixed>>|null  $logs
     */
    public function syncDevice(Device $device, ?array $logs = null): array
    {
        if ($logs === null) {
            $response = $this->fetchDeviceLogs($device);

            if (! $response['ok']) {
                return [
                    'ok' => false,
                    'imported' => 0,
                    'new' => 0,
                    'days' => 0,
                    'protected' => 0,
                    'unmatched' => [],
                    'message' => $response['message'],
                ];
            }

            $logs = $response['logs'];
        }

        $imported = 0;
        $newPunches = 0;
        $codes = [];
        $daysWithPunches = [];
        $daysToProcess = [];

        foreach ($logs as $log) {
            $userCode = (string) ($log['id'] ?? $log['uid'] ?? '');
            $timestamp = $log['timestamp'] ?? null;

            if ($userCode === '' || blank($timestamp)) {
                continue;
            }

            $punchTime = Carbon::parse($timestamp);
            $date = $punchTime->toDateString();

            $punch = FingerprintLog::updateOrCreate(
                [
                    'company_id' => $device->company_id,
                    'punch_code' => $userCode,
                    'punch_time' => $punchTime,
                ],
                [
                    'user_id' => null,
                    'device_id' => $device->id,
                    'company_id' => $device->company_id,
                    'type' => $this->normalizePunchType($log['type'] ?? null),
                    'source' => 'device',
                    'raw_data' => $log,
                ]
            );

            $imported++;
            $codes[$userCode] = true;
            $daysWithPunches[$date] = true;

            if ($punch->wasRecentlyCreated) {
                $newPunches++;
                $daysToProcess[$date] = true;
            }
        }

        // أي يوم بصماته موجودة بس صفوف الحضور بتاعته ناقصة بيتحسب من جديد كمان.
        // ده بيغطي إن حد يمسح يوم كامل من «الحضور والانصراف» ويعمل مزامنة تانية،
        // أو يمسح صف موظف واحد ليوم فيه بصمات — الاتنين بيرجعوا.
        $rebuildDays = [];

        foreach (array_keys($daysWithPunches) as $date) {
            if (! isset($daysToProcess[$date]) && $this->dayNeedsRebuild((string) $date, (int) $device->company_id)) {
                $rebuildDays[(string) $date] = true;
            }
        }

        // الأحدث الأول وبحد أقصى 20 يوم في المزامنة الواحدة، عشان مزامنة واحدة متبقاش تقيلة.
        if (count($rebuildDays) > 20) {
            $newestDays = array_keys($rebuildDays);
            rsort($newestDays);
            $rebuildDays = array_fill_keys(array_slice($newestDays, 0, 20), true);
        }

        $processDays = $daysToProcess + $rebuildDays;

        $protected = 0;
        $rebuiltDays = 0;

        foreach (array_keys($processDays) as $date) {
            $dayResult = $this->processDay((string) $date, (int) $device->company_id);
            $protected += $dayResult['protected'];

            // بنعدّ اليوم «اتحسب من جديد» بس لو الحساب غيّر فيه حاجة فعلًا.
            if ($dayResult['changed'] && isset($rebuildDays[(string) $date])) {
                $rebuiltDays++;
            }
        }

        $unmatched = $this->unmatchedPunchCodes((int) $device->company_id, array_keys($codes));

        if ($newPunches > 0) {
            $message = sprintf(
                '%s بصمة جديدة في %d يوم',
                number_format($newPunches),
                count($daysToProcess),
            );

            if ($rebuiltDays > 0) {
                $message .= sprintf(' — واتحسب من جديد %d يوم', $rebuiltDays);
            }
        } elseif ($rebuiltDays > 0) {
            $message = sprintf('مفيش بصمات جديدة — اتحسب من جديد %d يوم', $rebuiltDays);
        } else {
            $message = 'مفيش بصمات جديدة';
        }

        if ($protected > 0) {
            $message .= sprintf(' — %d صف معدّل بإيد اتساب زي ما هو', $protected);
        }

        $message .= DeviceSyncRunner::unmatchedText($unmatched);

        // نتيجة المزامنة بتتكتب في ملف حالة الجهاز وبتظهر في عمود «نتيجة آخر مزامنة».
        // (جدول devices مفيهوش أعمدة last_sync_* ولا synced_by، فمش بنكتب فيها.)
        DeviceSyncRunner::rememberStatus(
            $device,
            DeviceSyncRunner::STATUS_OK,
            $message,
            $newPunches,
            count($processDays),
            $protected,
            $unmatched,
        );

        app(AttendanceAuditService::class)->record(
            AttendanceAudit::ACTION_SYNCED,
            $device,
            [],
            [
                'device' => (string) ($device->location ?: $device->ip_address),
                'logs' => $imported,
                'new' => $newPunches,
                'days' => count($processDays),
                'rebuilt' => $rebuiltDays,
                'protected' => $protected,
            ],
            (int) $device->company_id,
        );

        return [
            'ok' => true,
            'imported' => $imported,
            'new' => $newPunches,
            'days' => count($processDays),
            'days_rebuilt' => $rebuiltDays,
            'days_with_punches' => count($daysWithPunches),
            'protected' => $protected,
            'unmatched' => $unmatched,
            'message' => 'تمت المزامنة بنجاح',
        ];
    }

    /**
     * هل اليوم ده عليه بصمات لموظفين معروفين ومحسوبة فعلاً في سجل الحضور؟
     *
     * المعيار هو التغطية الحقيقية مش وجود صف: شاشة «الحضور والانصراف» بتعمل صف
     * «غائب» تلقائي لأي يوم ممسوح أول ما تفتحها، فلو قِسنا بوجود الصفوف اليوم
     * هيبان محسوب وهو مش محسوب. فبنتأكد إن كل موظف بصم في اليوم ده له صف فيه
     * وقت حضور أو انصراف حقيقي، وإلا اليوم بيتحسب من جديد.
     */
    private function dayNeedsRebuild(string $date, int $companyId): bool
    {
        $start = Carbon::parse($date)->startOfDay();
        $end = $start->copy()->endOfDay();

        $punchedCodes = FingerprintLog::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereBetween('punch_time', [$start, $end])
            ->pluck('punch_code')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($punchedCodes === []) {
            return false;
        }

        $employeeIds = Employee::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where(function ($query) use ($punchedCodes): void {
                $query->whereIn('biometric_code', $punchedCodes)
                    ->orWhereIn('employee_code', $punchedCodes);
            })
            ->pluck('id')
            ->all();

        // مفيش موظف مطابق لأكواد البصمات دي، يبقى مفيش صفوف متوقعة أصلًا.
        if ($employeeIds === []) {
            return false;
        }

        // الصفوف اللي بتتعمل تلقائي كـ«غائب» أو «راحة» مش دليل إن اليوم اتحسب،
        // فالمعيار إن الموظف اللي بصم يبقى له صف فيه وقت حضور أو انصراف فعلي.
        $coveredIds = Attendance::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->onDate($date)
            ->whereIn('employee_id', $employeeIds)
            ->where(function ($query): void {
                $query->whereNotNull('check_in_time')->orWhereNotNull('check_out_time');
            })
            ->pluck('employee_id')
            ->unique()
            ->values()
            ->all();

        return count($coveredIds) < count($employeeIds);
    }

    /**
     * إعادة حساب يوم واحد، مع إرجاع أي صف عدّله إنسان لصورته اللي سابها.
     *
     * بيرجّع كمان هل اليوم اتغيّر فعلاً: يوم بصماته مش قابلة للحساب (زي بصمة
     * بعد نص الليل بتتحسب انصراف لليوم اللي قبله) بيتحسب من غير ما يتغيّر فيه
     * حاجة، فمينفعش نعدّه «اتحسب من جديد» في نتيجة المزامنة كل مرة.
     *
     * @return array{changed: bool, protected: int}
     */
    private function processDay(string $date, int $companyId): array
    {
        $before = $this->dayFingerprint($companyId, $date);

        $snapshots = $this->manuallyEditedRows($companyId, $date);

        app(AttendanceEngineService::class)->processDaily($date, $companyId);

        $restored = 0;

        foreach ($snapshots as $id => $attributes) {
            unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);

            Attendance::query()->withoutGlobalScopes()->whereKey($id)->update($attributes);
            $restored++;
        }

        return [
            'changed' => $this->dayFingerprint($companyId, $date) !== $before,
            'protected' => $restored,
        ];
    }

    /** بصمة مختصرة لصفوف اليوم، للمقارنة قبل الحساب وبعده. */
    private function dayFingerprint(int $companyId, string $date): string
    {
        $rows = Attendance::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->onDate($date)
            ->orderBy('id')
            ->get(['id', 'employee_id', 'check_in_time', 'check_out_time', 'status', 'total_hours', 'late_minutes', 'overtime_minutes', 'early_leave_minutes']);

        return md5($rows->map(fn (Attendance $row): string => implode('|', [
            (string) $row->id,
            (string) $row->employee_id,
            $row->check_in_time?->toDateTimeString() ?? '',
            $row->check_out_time?->toDateTimeString() ?? '',
            (string) $row->status,
            (string) $row->total_hours,
            (string) $row->late_minutes,
            (string) $row->overtime_minutes,
            (string) $row->early_leave_minutes,
        ]))->implode(';'));
    }

    /**
     * صفوف الحضور في اليوم اللي اتعدلت بإيد من شاشة الحضور (أو اتضافت بإيد)،
     * بصورتها الحالية قبل إعادة الحساب. التعديلات اليدوية مسجلة في سجل التعديلات.
     *
     * @return array<int, array<string, mixed>>
     */
    private function manuallyEditedRows(int $companyId, string $date): array
    {
        $rows = Attendance::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->onDate($date)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $editedIds = AttendanceAudit::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('auditable_type', Attendance::class)
            ->whereIn('action', [AttendanceAudit::ACTION_UPDATED, AttendanceAudit::ACTION_CREATED])
            ->whereIn('auditable_id', $rows->pluck('id')->all())
            ->pluck('auditable_id')
            ->all();

        if ($editedIds === []) {
            return [];
        }

        return $rows->whereIn('id', array_values(array_unique($editedIds)))
            ->mapWithKeys(fn (Attendance $row): array => [$row->id => $row->getAttributes()])
            ->all();
    }

    /**
     * أكواد بصمات موجودة على الجهاز وملهاش موظف في الشركة.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>
     */
    private function unmatchedPunchCodes(int $companyId, array $codes): array
    {
        $codes = array_values(array_unique(array_filter(
            array_map(fn ($code): string => trim((string) $code), $codes),
            fn (string $code): bool => $code !== '',
        )));

        if ($codes === []) {
            return [];
        }

        $employees = Employee::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['biometric_code', 'employee_code']);

        $known = [];

        foreach ($employees as $employee) {
            foreach ([$employee->biometric_code, $employee->employee_code] as $known_code) {
                if (filled($known_code)) {
                    $known[trim((string) $known_code)] = true;
                }
            }
        }

        return array_values(array_filter($codes, fn (string $code): bool => ! isset($known[$code])));
    }

    /**
     * ZKTeco devices return numeric attendance states, while the database stores
     * the normalized in/out values expected by the attendance engine.
     */
    private function normalizePunchType(mixed $type): string
    {
        $value = strtolower(trim((string) $type));

        if (in_array($value, ['1', '2', '5', 'out', 'c/out', 'cout'], true)) {
            return 'out';
        }

        return 'in';
    }
}
