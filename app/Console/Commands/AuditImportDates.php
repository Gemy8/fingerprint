<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only audit: lists fingerprint logs and attendance rows that sit on a date
 * that looks like a day/month swap of a day inside the attendance file.
 * It never updates or deletes anything.
 */
class AuditImportDates extends Command
{
    protected $signature = 'attendance:audit-import-dates
        {--company= : كود الشركة (اختياري، لو سبته فاضي بيفحص كل الشركات)}
        {--from=2026-12-01 : أول يوم موجود في ملف البصمة}
        {--to=2026-12-06 : آخر يوم موجود في ملف البصمة}
        {--months=18 : عدد الشهور اللي بيتم الفحص فيها للخلف}
        {--limit=200 : أقصى عدد صفوف بيتم عرضها في كل جدول}';

    protected $description = 'يعرض فقط (من غير أي تعديل) البصمات والحضور المسجلة على تواريخ تبدو مقلوبة يوم/شهر';

    public function handle(): int
    {
        $from = $this->parseDate((string) $this->option('from'));
        $to = $this->parseDate((string) $this->option('to'));

        if (! $from || ! $to || $from->greaterThan($to)) {
            $this->error('تاريخ البداية أو النهاية غير صحيح. استخدم الصيغة YYYY-MM-DD.');

            return self::FAILURE;
        }

        $companyId = $this->option('company');
        $months = max(1, (int) $this->option('months'));
        $limit = max(1, (int) $this->option('limit'));
        $windowStart = $from->copy()->subMonths($months)->startOfDay();
        $windowEnd = $to->copy()->endOfDay();

        $swapped = $this->swappedDates($from, $to);

        $this->line('فحص من ' . $windowStart->toDateString() . ' إلى ' . $windowEnd->toDateString());
        $this->line('أيام الملف: ' . $from->toDateString() . ' إلى ' . $to->toDateString());
        $this->line('تواريخ مقلوبة محتملة: ' . (count($swapped) > 0 ? implode('، ', array_keys($swapped)) : 'مفيش'));
        $this->newLine();

        if (! Schema::hasTable('fingerprint_logs') || ! Schema::hasTable('attendances')) {
            $this->error('جدول fingerprint_logs أو attendances مش موجود في قاعدة البيانات دي.');

            return self::FAILURE;
        }

        $logs = $this->logsQuery($companyId, $windowStart, $windowEnd);
        $attendances = $this->attendancesQuery($companyId, $windowStart, $windowEnd);

        $suspiciousLogs = [];
        $allLogDates = [];

        foreach ($logs as $log) {
            $date = $this->dateOf($log->punch_time);

            if ($date === null) {
                continue;
            }

            $allLogDates[$date] = ($allLogDates[$date] ?? 0) + 1;

            if (isset($swapped[$date])) {
                $suspiciousLogs[] = $log;
            }
        }

        $suspiciousAttendances = [];
        $allAttendanceDates = [];

        foreach ($attendances as $attendance) {
            $date = $this->dateOf($attendance->work_date);

            if ($date === null) {
                continue;
            }

            $allAttendanceDates[$date] = ($allAttendanceDates[$date] ?? 0) + 1;

            if (isset($swapped[$date])) {
                $suspiciousAttendances[] = $attendance;
            }
        }

        $this->renderSummary($swapped, $suspiciousLogs, $suspiciousAttendances);
        $this->renderLogDetails($suspiciousLogs, $swapped, $limit);
        $this->renderAttendanceDetails($suspiciousAttendances, $swapped, $limit);
        $this->renderFileDates($from, $to, $allLogDates, $allAttendanceDates);
        $this->renderStrayDates($from, $to, $allLogDates, $allAttendanceDates);

        $this->newLine();
        $this->info('الفحص ده للقراءة فقط. مفيش أي صف اتعدل أو اتحذف.');
        $this->line('لو الأرقام دي فعلاً من استيراد قديم بالترتيب الغلط، احذفها بعد ما تتأكد. متحذفش قبل ما تشوف الصفوف.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function swappedDates(Carbon $from, Carbon $to): array
    {
        $swapped = [];
        $cursor = $from->copy()->startOfDay();
        $last = $to->copy()->startOfDay();

        while ($cursor->lessThanOrEqualTo($last)) {
            $day = (int) $cursor->format('j');
            $month = (int) $cursor->format('n');

            if ($day <= 12 && $day !== $month) {
                $candidate = Carbon::create($cursor->year, $day, $month)->startOfDay();

                if ($candidate->year === $cursor->year) {
                    $swapped[$candidate->toDateString()] = $cursor->toDateString();
                }
            }

            $cursor->addDay();
        }

        ksort($swapped);

        return $swapped;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function logsQuery(mixed $companyId, Carbon $windowStart, Carbon $windowEnd)
    {
        $query = DB::table('fingerprint_logs')
            ->select(['id', 'company_id', 'punch_code', 'punch_time', 'type', 'source'])
            ->where('punch_time', '>=', $windowStart->format('Y-m-d H:i:s'))
            ->where('punch_time', '<=', $windowEnd->format('Y-m-d H:i:s'))
            ->orderBy('punch_time')
            ->orderBy('id');

        if ($companyId !== null && $companyId !== '') {
            $query->where('company_id', (int) $companyId);
        }

        return $query->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function attendancesQuery(mixed $companyId, Carbon $windowStart, Carbon $windowEnd)
    {
        $query = DB::table('attendances')
            ->select(['id', 'company_id', 'employee_id', 'work_date', 'check_in_time', 'check_out_time', 'status', 'source'])
            ->where('work_date', '>=', $windowStart->format('Y-m-d'))
            ->where('work_date', '<=', $windowEnd->format('Y-m-d'))
            ->orderBy('work_date')
            ->orderBy('id');

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'name')) {
            $query->addSelect('employees.name as employee_name')
                ->leftJoin('employees', 'employees.id', '=', 'attendances.employee_id');
        }

        if ($companyId !== null && $companyId !== '') {
            $query->where('attendances.company_id', (int) $companyId);
        }

        return $query->get();
    }

    private function dateOf(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseDate(string $value): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, string>  $swapped
     * @param  array<int, object>  $logs
     * @param  array<int, object>  $attendances
     */
    private function renderSummary(array $swapped, array $logs, array $attendances): void
    {
        if ($swapped === []) {
            $this->line('مفيش تواريخ مقلوبة محتملة في المدى اللي اتحدد.');

            return;
        }

        $logCounts = [];
        foreach ($logs as $log) {
            $date = $this->dateOf($log->punch_time);
            $logCounts[$date] = ($logCounts[$date] ?? 0) + 1;
        }

        $attendanceCounts = [];
        foreach ($attendances as $attendance) {
            $date = $this->dateOf($attendance->work_date);
            $attendanceCounts[$date] = ($attendanceCounts[$date] ?? 0) + 1;
        }

        $rows = [];

        foreach ($swapped as $date => $original) {
            $rows[] = [
                $date,
                $original,
                (string) ($logCounts[$date] ?? 0),
                (string) ($attendanceCounts[$date] ?? 0),
            ];
        }

        $this->table(['التاريخ المشكوك فيه', 'أصله المفروض', 'بصمات', 'حضور'], $rows);
        $this->line('الإجمالي: ' . count($logs) . ' بصمة و' . count($attendances) . ' سجل حضور على تواريخ مقلوبة.');
        $this->newLine();
    }

    /**
     * @param  array<int, object>  $logs
     * @param  array<string, string>  $swapped
     */
    private function renderLogDetails(array $logs, array $swapped, int $limit): void
    {
        if ($logs === []) {
            return;
        }

        $rows = [];

        foreach (array_slice($logs, 0, $limit) as $log) {
            $date = $this->dateOf($log->punch_time);

            $rows[] = [
                (string) $log->id,
                (string) $log->company_id,
                (string) $log->punch_code,
                (string) $log->punch_time,
                (string) ($log->type ?? '-'),
                (string) ($log->source ?? '-'),
                $swapped[$date] ?? '-',
            ];
        }

        $this->line('بصمات على تواريخ مقلوبة:');
        $this->table(['id', 'شركة', 'كود', 'الوقت المسجل', 'نوع', 'مصدر', 'المفروض يكون'], $rows);

        if (count($logs) > $limit) {
            $this->line('فيه ' . (count($logs) - $limit) . ' صف كمان مش معروض. كبّر --limit لو محتاجه.');
        }

        $this->newLine();
    }

    /**
     * @param  array<int, object>  $attendances
     * @param  array<string, string>  $swapped
     */
    private function renderAttendanceDetails(array $attendances, array $swapped, int $limit): void
    {
        if ($attendances === []) {
            return;
        }

        $rows = [];

        foreach (array_slice($attendances, 0, $limit) as $attendance) {
            $date = $this->dateOf($attendance->work_date);
            $name = property_exists($attendance, 'employee_name') ? (string) ($attendance->employee_name ?? '-') : '-';

            $rows[] = [
                (string) $attendance->id,
                (string) $attendance->company_id,
                $name,
                (string) $attendance->employee_id,
                (string) $attendance->work_date,
                (string) ($attendance->check_in_time ?? '-'),
                (string) ($attendance->check_out_time ?? '-'),
                (string) ($attendance->status ?? '-'),
                $swapped[$date] ?? '-',
            ];
        }

        $this->line('سجلات حضور على تواريخ مقلوبة:');
        $this->table(['id', 'شركة', 'موظف', 'employee_id', 'work_date', 'دخول', 'خروج', 'حالة', 'المفروض يكون'], $rows);

        if (count($attendances) > $limit) {
            $this->line('فيه ' . (count($attendances) - $limit) . ' صف كمان مش معروض. كبّر --limit لو محتاجه.');
        }

        $this->newLine();
    }

    /**
     * @param  array<string, int>  $logDates
     * @param  array<string, int>  $attendanceDates
     */
    private function renderStrayDates(Carbon $from, Carbon $to, array $logDates, array $attendanceDates): void
    {
        $months = [$from->format('Y-m'), $to->format('Y-m')];
        $dates = array_unique(array_merge(array_keys($logDates), array_keys($attendanceDates)));
        sort($dates);

        $rows = [];

        foreach ($dates as $date) {
            if (! in_array(substr($date, 0, 7), $months, true)) {
                continue;
            }

            if ($date >= $from->toDateString() && $date <= $to->toDateString()) {
                continue;
            }

            $rows[] = [$date, (string) ($logDates[$date] ?? 0), (string) ($attendanceDates[$date] ?? 0)];
        }

        if ($rows === []) {
            return;
        }

        $this->line('أيام في نفس شهر الملف بس خارج أيام الملف (ممكن تكون استيراد زيادة أو تجربة):');
        $this->table(['اليوم', 'بصمات', 'حضور'], $rows);
        $this->newLine();
    }

    /**
     * @param  array<string, int>  $logDates
     * @param  array<string, int>  $attendanceDates
     */
    private function renderFileDates(Carbon $from, Carbon $to, array $logDates, array $attendanceDates): void
    {
        $rows = [];
        $cursor = $from->copy()->startOfDay();
        $last = $to->copy()->startOfDay();

        while ($cursor->lessThanOrEqualTo($last)) {
            $date = $cursor->toDateString();
            $rows[] = [$date, (string) ($logDates[$date] ?? 0), (string) ($attendanceDates[$date] ?? 0)];
            $cursor->addDay();
        }

        $this->line('الأيام الحقيقية اللي في الملف:');
        $this->table(['اليوم', 'بصمات', 'حضور'], $rows);
    }
}
