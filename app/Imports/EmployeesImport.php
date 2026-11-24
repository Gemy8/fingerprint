<?php

namespace App\Imports;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class EmployeesImport implements ToCollection
{
    private int $createdCount = 0;
    private int $updatedCount = 0;

    /** @var array<int, string> */
    private array $errors = [];

    public function __construct(private readonly Company $company)
    {
    }

    public function collection(Collection $rows): void
    {
        $newEmployees = $rows
            ->skip(1)
            ->filter(fn ($row): bool => trim((string) ($row[0] ?? '')) !== '')
            ->filter(fn ($row): bool => ! Employee::query()
                ->where('company_id', $this->company->id)
                ->where('employee_code', trim((string) ($row[0] ?? '')))
                ->exists())
            ->count();

        app(SubscriptionService::class)->ensureCanAddEmployee($this->company, $newEmployees);

        $rows->skip(1)->values()->each(function ($row, int $index): void {
            $this->importRow($row, $index + 2);
        });
    }

    public function createdCount(): int
    {
        return $this->createdCount;
    }

    public function updatedCount(): int
    {
        return $this->updatedCount;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function importRow(mixed $row, int $rowNumber): void
    {
        $employeeCode = trim((string) ($row[0] ?? ''));
        $name = trim((string) ($row[1] ?? ''));

        if ($employeeCode === '' && $name === '') {
            return;
        }

        $existing = Employee::query()
            ->where('company_id', $this->company->id)
            ->where('employee_code', $employeeCode)
            ->first();

        $primaryShiftId = $this->shiftId($row[4] ?? null);
        $additionalShiftResult = $this->additionalShiftIds($row[5] ?? null, $primaryShiftId);

        if ($additionalShiftResult['missing'] !== []) {
            $this->errors[] = 'صف ' . $rowNumber . ': الورديات الإضافية غير موجودة: ' . implode(', ', $additionalShiftResult['missing']);

            return;
        }

        $data = [
            'company_id' => $this->company->id,
            'employee_code' => $employeeCode,
            'name' => $name,
            'biometric_code' => $this->blankToNull($row[2] ?? null),
            'department_id' => $this->departmentId($row[3] ?? null),
            'shift_id' => $primaryShiftId,
            'phone' => $this->blankToNull($row[6] ?? null),
            'email' => $this->blankToNull($row[7] ?? null),
            'hire_date' => $this->parseDate($row[8] ?? null),
            'salary' => $this->number($row[9] ?? 0),
            'overtime_hour_rate' => $this->number($row[10] ?? 0),
            'insurance_deduction' => $this->number($row[11] ?? 0),
            'annual_leave_days' => (int) $this->number($row[12] ?? 21),
            'casual_leave_days' => (int) $this->number($row[13] ?? 7),
            'sick_leave_days' => (int) $this->number($row[14] ?? 30),
            'status' => $this->boolean($row[15] ?? true),
        ];

        $validator = Validator::make($data, [
            'employee_code' => [
                'required',
                'string',
                Rule::unique('employees', 'employee_code')
                    ->where('company_id', $this->company->id)
                    ->ignore($existing?->id),
            ],
            'name' => [
                'required',
                'string',
                Rule::unique('employees', 'name')
                    ->where('company_id', $this->company->id)
                    ->ignore($existing?->id),
            ],
            'biometric_code' => [
                'nullable',
                'string',
                Rule::unique('employees', 'biometric_code')
                    ->where('company_id', $this->company->id)
                    ->ignore($existing?->id),
            ],
            'email' => ['nullable', 'email'],
        ]);

        if ($validator->fails()) {
            $this->errors[] = 'صف ' . $rowNumber . ': ' . $validator->errors()->first();

            return;
        }

        $employee = Employee::updateOrCreate(
            [
                'company_id' => $this->company->id,
                'employee_code' => $employeeCode,
            ],
            $data,
        );

        $employee->shifts()->sync($additionalShiftResult['ids']);

        $employee->wasRecentlyCreated ? $this->createdCount++ : $this->updatedCount++;
    }

    private function departmentId(mixed $value): ?int
    {
        $name = trim((string) $value);

        if ($name === '') {
            return null;
        }

        return Department::query()
            ->firstOrCreate(['company_id' => $this->company->id, 'name' => $name])
            ->id;
    }

    private function shiftId(mixed $value): ?int
    {
        $identifier = trim((string) $value);

        if ($identifier === '') {
            return null;
        }

        if (is_numeric($identifier)) {
            return Shift::query()
                ->where('company_id', $this->company->id)
                ->whereKey((int) $identifier)
                ->value('id');
        }

        return Shift::query()
            ->where('company_id', $this->company->id)
            ->where('name', $identifier)
            ->value('id');
    }

    /**
     * @return array{ids: array<int, int>, missing: array<int, string>}
     */
    private function additionalShiftIds(mixed $value, ?int $primaryShiftId = null): array
    {
        $ids = [];
        $missing = [];

        foreach ($this->shiftTokens($value) as $token) {
            $shiftId = $this->shiftId($token);

            if (! $shiftId) {
                $missing[] = $token;

                continue;
            }

            if ($primaryShiftId && (int) $shiftId === (int) $primaryShiftId) {
                continue;
            }

            $ids[] = (int) $shiftId;
        }

        return [
            'ids' => array_values(array_unique($ids)),
            'missing' => array_values(array_unique($missing)),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function shiftTokens(mixed $value): array
    {
        $text = trim((string) $value);

        if ($text === '') {
            return [];
        }

        $tokens = preg_split('/[,\n;،]+/u', $text) ?: [];

        return array_values(array_filter(array_map('trim', $tokens), fn (string $token): bool => $token !== ''));
    }

    private function parseDate(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
        }

        return Carbon::parse((string) $value)->toDateString();
    }

    private function number(mixed $value): float
    {
        return (float) str_replace(',', '', (string) ($value ?? 0));
    }

    private function boolean(mixed $value): bool
    {
        $value = mb_strtolower(trim((string) $value));

        return ! in_array($value, ['0', 'false', 'no', 'لا', 'غير نشط', 'inactive'], true);
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
