<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FingerprintLogsPreviewImport implements ToCollection
{
    private int $importedCount = 0;

    /** @var array<string, true> */
    private array $importedDates = [];

    public function collection(Collection $rows): void
    {
        $rows = $rows->values();
        $headerMap = $this->buildHeaderMap($rows->first());
        $skipHeader = ! empty($headerMap);
        $dataRows = $rows->skip($skipHeader ? 1 : 0)->values();

        $dataRows->each(function ($row) use ($headerMap): void {
            $punchTime = $this->parsePunchTime(
                $this->rowValue(
                    $row,
                    $this->columnIndex($headerMap, [
                        'date time', 'datetime', 'punch time', 'time', 'timestamp', 'datetime in', 'الوقت', 'التاريخ',
                    ], 3) ?? $this->columnIndex($headerMap, ['date', 'day'], 1)
                )
            );

            if ($punchTime) {
                $this->importedDates[$punchTime->toDateString()] = true;
                $this->importedCount++;
            }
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
