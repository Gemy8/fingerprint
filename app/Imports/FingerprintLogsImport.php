<?php

namespace App\Imports;

use App\Models\Attendance;
use App\Models\FingerprintLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FingerprintLogsImport implements ToCollection
{
    private int $importedCount = 0;

    /** @var array<string, true> */
    private array $importedDates = [];

    /** @var array<string, array{row: int, column: string, value: string}> */
    private array $invalidRows = [];

    private int $deletedAttendances = 0;

    private int $deletedPunches = 0;

    /**
     * @param  bool  $replaceExisting  false = إضافة البصمات فقط من غير حذف بيانات اليوم
     * @param  int|null  $actorId  المستخدم اللي رفع الملف، بيتسجل على كل بصمة
     */
    public function __construct(
        private readonly int $companyId,
        private readonly bool $replaceExisting = true,
        private readonly ?int $actorId = null,
    ) {
    }

    public function collection(Collection $rows): void
    {
        $rows = $rows->values();
        $headerMap = $this->buildHeaderMap($rows->first());
        $skipHeader = ! empty($headerMap);
        $dataRows = $rows->skip($skipHeader ? 1 : 0)->values();
        $timeIndex = $this->timeColumnIndex($headerMap);
        $datesToReplace = $this->extractImportedDates($dataRows, $timeIndex, $skipHeader);

        DB::transaction(function () use ($dataRows, $headerMap, $timeIndex, $skipHeader, $datesToReplace): void {
            if ($this->replaceExisting && $datesToReplace !== []) {
                // whereIn على عمود work_date (نوعه date) بيستخدم الفهرس،
                // بدل DATE(work_date) اللي بيمنع استخدامه.
                $this->deletedAttendances = Attendance::query()
                    ->where('company_id', $this->companyId)
                    ->whereIn('work_date', $datesToReplace)
                    ->delete();

                $this->deletedPunches = FingerprintLog::query()
                    ->where('company_id', $this->companyId)
                    ->where(function ($query) use ($datesToReplace): void {
                        foreach ($datesToReplace as $date) {
                            $query->orWhereBetween('punch_time', [$date . ' 00:00:00', $date . ' 23:59:59']);
                        }
                    })
                    ->delete();
            }

            $dataRows->each(function ($row, $rowIndex) use ($headerMap, $timeIndex, $skipHeader): void {
                $userCode = trim((string) $this->rowValue($row, $this->columnIndex($headerMap, [
                    'user id', 'userid', 'employee id', 'employee code', 'code', 'user', 'رقم الموظف', 'الكود',
                ], 0)));

                $rawPunchValue = $this->rowValue($row, $timeIndex);
                $punchTime = $this->parsePunchTime($rawPunchValue);

                if ($punchTime === null) {
                    $this->registerInvalidRow($row, $rowIndex, $timeIndex, $rawPunchValue, $skipHeader);

                    return;
                }

                if ($userCode === '') {
                    return;
                }

                $stateValue = $this->rowValue($row, $this->columnIndex($headerMap, [
                    'state', 'State', 'status', 'type', 'verify type', 'direction', 'الحالة',
                ], 4) ?? 2);

                FingerprintLog::updateOrCreate(
                    [
                        'company_id' => $this->companyId,
                        'punch_code' => $userCode,
                        'punch_time' => $punchTime,
                    ],
                    [
                        'user_id' => null,
                        'company_id' => $this->companyId,
                        'device_id' => null,
                        'type' => $this->parsePunchTypeFromState($stateValue),
                        'source' => 'excel',
                        'imported_by' => $this->actorId,
                        'imported_at' => now(),
                        'raw_data' => $row->toArray(),
                    ],
                );

                $this->importedCount++;
                $this->importedDates[$punchTime->toDateString()] = true;
            });
        });
    }

    public function importedCount(): int
    {
        return $this->importedCount;
    }

    /** عدد صفوف الحضور اللي اتحذفت قبل الاستيراد. */
    public function deletedAttendances(): int
    {
        return $this->deletedAttendances;
    }

    /** عدد البصمات اللي اتحذفت قبل الاستيراد. */
    public function deletedPunches(): int
    {
        return $this->deletedPunches;
    }

    public function importedDates(): array
    {
        return array_keys($this->importedDates);
    }

    /**
     * @return array<int, array{row: int, column: string, value: string}>
     */
    public function invalidRows(): array
    {
        return array_values($this->invalidRows);
    }

    private function timeColumnIndex(array $headerMap): ?int
    {
        return $this->columnIndex($headerMap, [
            'date time', 'datetime', 'punch time', 'time', 'timestamp', 'datetime in', 'الوقت', 'التاريخ',
        ], 3) ?? $this->columnIndex($headerMap, ['date', 'day'], 1);
    }

    private function registerInvalidRow(mixed $row, int $rowIndex, ?int $columnIndex, mixed $value, bool $skipHeader): void
    {
        if ($this->isBlankRow($row)) {
            return;
        }

        $rowNumber = $rowIndex + ($skipHeader ? 2 : 1);
        $key = $rowNumber . '|' . $columnIndex;

        if (isset($this->invalidRows[$key])) {
            return;
        }

        $this->invalidRows[$key] = [
            'row' => $rowNumber,
            'column' => $this->columnLetter($columnIndex),
            'value' => $this->shortValue($value),
        ];
    }

    private function isBlankRow(mixed $row): bool
    {
        if (! $row instanceof Collection) {
            return true;
        }

        foreach ($row->all() as $value) {
            if (is_object($value)) {
                return false;
            }

            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function columnLetter(?int $index): string
    {
        if (! is_int($index) || $index < 0) {
            return '-';
        }

        return Coordinate::stringFromColumnIndex($index + 1);
    }

    private function shortValue(mixed $value): string
    {
        if (is_object($value)) {
            return '(قيمة غير نصية)';
        }

        $text = trim((string) $value);

        if ($text === '') {
            return '(فاضي)';
        }

        if (! mb_check_encoding($text, 'UTF-8')) {
            return '(قيمة غير مقروءة)';
        }

        if (mb_strlen($text) > 30) {
            $text = mb_substr($text, 0, 30) . '...';
        }

        return $text;
    }

    private function extractImportedDates(Collection $rows, ?int $timeIndex, bool $skipHeader): array
    {
        $dates = [];

        $rows->each(function ($row, $rowIndex) use (&$dates, $timeIndex, $skipHeader): void {
            $rawValue = $this->rowValue($row, $timeIndex);
            $punchTime = $this->parsePunchTime($rawValue);

            if ($punchTime === null) {
                $this->registerInvalidRow($row, $rowIndex, $timeIndex, $rawValue, $skipHeader);

                return;
            }

            $dates[$punchTime->toDateString()] = true;
        });

        return array_keys($dates);
    }

    private function parsePunchTypeFromState(mixed $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace([' ', "\t", "\n", "\r"], '', $value);

        if ($value === '') {
            return 'in';
        }

        if (in_array($value, ['c/out', 'cout', 'out', 'o'], true) || str_contains($value, 'خروج')) {
            return 'out';
        }

        if (in_array($value, ['c/in', 'cin', 'in', 'i'], true) || str_contains($value, 'دخول')) {
            return 'in';
        }

        return 'in';
    }

    private function buildHeaderMap(mixed $firstRow): array
    {
        if (! $firstRow instanceof Collection) {
            return [];
        }

        $map = [];

        foreach ($firstRow->values()->all() as $index => $value) {
            $normalized = strtolower(trim((string) $value));

            if ($normalized !== '') {
                $map[$normalized] = $index;
            }
        }

        return $map;
    }

    private function columnIndex(array $headerMap, array $candidates, ?int $fallback = null): ?int
    {
        foreach ($candidates as $candidate) {
            $candidate = strtolower(trim($candidate));

            if (array_key_exists($candidate, $headerMap)) {
                return $headerMap[$candidate];
            }
        }

        return $fallback;
    }

    private function rowValue(mixed $row, ?int $index): mixed
    {
        if (! is_int($index) || $index < 0) {
            return null;
        }

        return $row[$index] ?? null;
    }

    private function parsePunchTime(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        if ($value === null || is_bool($value) || is_array($value)) {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (float) $value;

            if ($serial < 1 || $serial > 2958465) {
                return null;
            }

            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($serial));
            } catch (\Throwable) {
                return null;
            }
        }

        $text = trim((string) $value);

        if ($text === '' || ! mb_check_encoding($text, 'UTF-8')) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $text) === 1 || mb_strlen($text) > 40) {
            return null;
        }

        foreach (['m/d/Y g:i A', 'm/d/Y h:i A', 'm-d-Y g:i A', 'm/d/Y G:i', 'm/d/Y H:i', 'm/d/Y', 'd/m/Y g:i A', 'd/m/Y h:i A', 'd-m-Y g:i A', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $text);
            } catch (\Throwable) {
                continue;
            }

            if ($parsed instanceof Carbon) {
                return $parsed;
            }
        }

        if (preg_match('/\d/', $text) !== 1 || preg_match('#[/:.\-]#', $text) !== 1) {
            return null;
        }

        try {
            return Carbon::parse($text);
        } catch (\Throwable) {
            return null;
        }
    }
}


