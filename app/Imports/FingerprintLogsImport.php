<?php

namespace App\Imports;

use App\Models\Attendance;
use App\Models\FingerprintLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FingerprintLogsImport implements ToCollection
{
    private int $importedCount = 0;

    /** @var array<string, true> */
    private array $importedDates = [];

    public function __construct(private readonly int $companyId)
    {
    }

    public function collection(Collection $rows): void
    {
        $rows = $rows->values();
        $headerMap = $this->buildHeaderMap($rows->first());
        $skipHeader = ! empty($headerMap);
        $dataRows = $rows->skip($skipHeader ? 1 : 0)->values();
        $datesToReplace = $this->extractImportedDates($dataRows, $headerMap);

        DB::transaction(function () use ($dataRows, $headerMap, $datesToReplace): void {
            if ($datesToReplace !== []) {
                Attendance::query()
                    ->where('company_id', $this->companyId)
                    ->whereIn(DB::raw('DATE(work_date)'), $datesToReplace)
                    ->delete();

                FingerprintLog::query()
                    ->where('company_id', $this->companyId)
                    ->whereIn(DB::raw('DATE(punch_time)'), $datesToReplace)
                    ->delete();
            }

            $dataRows->each(function ($row) use ($headerMap): void {
                $userCode = trim((string) $this->rowValue($row, $this->columnIndex($headerMap, [
                    'user id', 'userid', 'employee id', 'employee code', 'code', 'user', 'رقم الموظف', 'الكود',
                ], 0)));

                $punchTime = $this->parsePunchTime(
                    $this->rowValue(
                        $row,
                        $this->columnIndex($headerMap, [
                            'date time', 'datetime', 'punch time', 'time', 'timestamp', 'datetime in', 'الوقت', 'التاريخ',
                        ], 3) ?? $this->columnIndex($headerMap, ['date', 'day'], 1)
                    )
                );

                if ($userCode === '' || ! $punchTime) {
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

    public function importedDates(): array
    {
        return array_keys($this->importedDates);
    }

    private function extractImportedDates(Collection $rows, array $headerMap): array
    {
        $dates = [];

        $rows->each(function ($row) use (&$dates, $headerMap): void {
            $punchTime = $this->parsePunchTime(
                $this->rowValue(
                    $row,
                    $this->columnIndex($headerMap, [
                        'date time', 'datetime', 'punch time', 'time', 'timestamp', 'datetime in', 'الوقت', 'التاريخ',
                    ], 3) ?? $this->columnIndex($headerMap, ['date', 'day'], 1)
                )
            );

            if ($punchTime) {
                $dates[$punchTime->toDateString()] = true;
            }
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
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
        }

        $value = trim((string) $value);

        foreach (['d/m/Y g:i A', 'd/m/Y h:i A', 'd-m-Y g:i A', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value);
            } catch (\Throwable) {
                // Try next format.
            }
        }

        return Carbon::parse($value);
    }
}
