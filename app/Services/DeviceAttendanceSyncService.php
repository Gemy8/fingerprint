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

        $protected = 0;

        foreach (array_keys($daysToProcess) as $date) {
            $protected += $this->processDay($date, (int) $device->company_id);
        }

        $unmatched = $this->unmatchedPunchCodes((int) $device->company_id, array_keys($codes));

        $message = sprintf(
            '%s بصمة جديدة في %d يوم',
            number_format($newPunches),
            count($daysToProcess),
        );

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
            count($daysToProcess),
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
                'days' => count($daysToProcess),
                'protected' => $protected,
            ],
            (int) $device->company_id,
        );

        return [
            'ok' => true,
            'imported' => $imported,
            'new' => $newPunches,
            'days' => count($daysToProcess),
            'days_with_punches' => count($daysWithPunches),
            'protected' => $protected,
            'unmatched' => $unmatched,
            'message' => 'تمت المزامنة بنجاح',
        ];
    }

    /**
     * إعادة حساب يوم واحد، مع إرجاع أي صف عدّله إنسان لصورته اللي سابها.
     *
     * @return int  عدد الصفوف اللي اتحميت
     */
    private function processDay(string $date, int $companyId): int
    {
        $snapshots = $this->manuallyEditedRows($companyId, $date);

        app(AttendanceEngineService::class)->processDaily($date, $companyId);

        $restored = 0;

        foreach ($snapshots as $id => $attributes) {
            unset($attributes['id'], $attributes['created_at'], $attributes['updated_at']);

            Attendance::query()->withoutGlobalScopes()->whereKey($id)->update($attributes);
            $restored++;
        }

        return $restored;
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
