<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Imports\FingerprintLogsImport;
use App\Imports\FingerprintLogsPreviewImport;
use App\Models\Attendance;
use App\Models\Company;
use App\Services\AttendanceEngineService;
use App\Services\SubscriptionService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use UnitEnum;

class ExcelImport extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPagePermission;

    protected string $view = 'filament.pages.excel-import';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';

    protected static ?string $navigationLabel = 'رفع ملف الحضور';

    protected static ?string $title = 'رفع ملف الحضور';

    protected static ?string $permissionName = 'attendance.manage';

    public ?array $data = [];

    public ?array $lastImportSummary = null;

    public ?array $importPreview = null;

    public array $importSnapshots = [];

    public array $importDecisions = [];

    public function mount(): void
    {
        $this->form->fill([
            'company_id' => $this->defaultCompanyId(),
            'process_date' => now()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ملف البصمة')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => $this->companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => $this->shouldLockCompanyField())
                            ->dehydrated()
                            ->required(),

                        DatePicker::make('process_date')
                            ->label('يوم المعالجة')
                            ->required(),

                        Forms\Components\FileUpload::make('file')
                            ->label('ملف Excel / CSV ')
                            ->helperText('يدعم xls و xlsx و csv.')
                            ->rules('mimes:xls,xlsx,csv')
                            ->validationMessages([
                                'mimes' => 'الملف غير مدعوم. الصيغ المسموح بها: xls, xlsx, csv.',
                            ])
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'application/msexcel',
                                'application/x-msexcel',
                                'application/x-ms-excel',
                                'application/excel',
                                'text/csv',
                                'application/csv',
                            ])
                            ->required()
                            ->disk('public')
                            ->directory('attendance-imports')
                            ->storeFiles(false),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function processAttendanceFile(): void
    {
        $data = $this->form->getState();
        $company = Company::query()->findOrFail((int) ($data['company_id'] ?? 0));
        app(SubscriptionService::class)->ensureWithinEmployeeLimitForAttendance($company);

        $path = $this->resolveUploadedFilePath($data['file'] ?? null);

        if (! $path) {
            throw new \RuntimeException('Uploaded attendance file not found.');
        }

        if ($this->importPreview === null) {
            $this->prepareImportPreview($company, $path, (string) ($data['process_date'] ?? now()->toDateString()));

            return;
        }

        $this->applyImport($company, $path, (string) ($data['process_date'] ?? now()->toDateString()));
    }

    public function setAllImportDecisions(string $decision): void
    {
        if (! in_array($decision, ['keep_old', 'use_new'], true) || ! $this->importPreview) {
            return;
        }

        foreach ($this->importPreview['conflicts'] as $conflict) {
            $this->importDecisions[$conflict['key']] = $decision;
        }
    }

    protected function companyOptions(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $query = Company::query();

        if (! $user->hasRole('super_admin')) {
            $query->whereIn('id', $user->activeCompanyIds());
        }

        return $query->pluck('name', 'id')->all();
    }

    protected function defaultCompanyId(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->hasRole('super_admin')) {
            return Company::query()->value('id');
        }

        return $user->activeCompanyIds()[0] ?? null;
    }

    protected function shouldLockCompanyField(): bool
    {
        $user = auth()->user();

        return $user && ! $user->hasRole('super_admin') && count($user->activeCompanyIds()) === 1;
    }

    private function prepareImportPreview(Company $company, string $path, string $processDate): void
    {
        [$dates, $importedCount] = $this->detectImportedDates($path);

        if ($dates === []) {
            $dates = [Carbon::parse($processDate)->toDateString()];
        }

        $oldSnapshots = $this->loadAttendanceSnapshots($company->id, $dates);
        [$summary, $newSnapshots] = $this->simulateImport($company->id, $path, $processDate);
        $conflicts = $this->buildConflicts($oldSnapshots, $newSnapshots);

        if ($conflicts === []) {
            $this->importPreview = null;
            $this->importSnapshots = [];
            $this->importDecisions = [];

            $result = $this->executeImport($company, $path, $processDate, []);

            $this->lastImportSummary = $result;

            Notification::make()
                ->title('تم رفع الملف بنجاح')
                ->body('تم استيراد ' . ($result['logs'] ?? $importedCount) . ' بصمة ومراجعة ' . ($result['days'] ?? count($dates)) . ' يوم.')
                ->success()
                ->send();

            return;
        }

        $this->importPreview = [
            'dates' => $dates,
            'summary' => $summary,
            'conflicts' => $conflicts,
        ];

        $this->importSnapshots = $this->indexSnapshots($oldSnapshots, $conflicts);
        $this->importDecisions = [];

        foreach ($conflicts as $conflict) {
            $this->importDecisions[$conflict['key']] = 'keep_old';
        }

        $this->lastImportSummary = null;

        Notification::make()
            ->title('تم العثور على تعارضات')
            ->body('يوجد ' . count($conflicts) . ' سجل مختلف. راجعها ثم اختر الاحتفاظ بالقديم أو اعتماد الجديد.')
            ->warning()
            ->send();
    }

    private function applyImport(Company $company, string $path, string $processDate): void
    {
        if (! $this->importPreview) {
            $this->prepareImportPreview($company, $path, $processDate);

            return;
        }

        $result = $this->executeImport(
            $company,
            $path,
            $processDate,
            $this->importSnapshots,
            $this->importDecisions,
        );

        $this->lastImportSummary = $result;
        $this->importPreview = null;
        $this->importSnapshots = [];
        $this->importDecisions = [];

        Notification::make()
            ->title('تم تطبيق الاستيراد')
            ->body('تم استيراد ' . ($result['logs'] ?? 0) . ' بصمة على ' . ($result['days'] ?? 0) . ' يوم.')
            ->success()
            ->send();
    }

    /**
     * @return array{0: array<int, string>, 1: int}
     */
    private function detectImportedDates(string $path): array
    {
        $import = new FingerprintLogsPreviewImport();
        $this->importWithDetectedReader($import, $path);

        return [$import->importedDates(), $import->importedCount()];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, array<string, mixed>>}
     */
    private function simulateImport(int $companyId, string $path, string $processDate): array
    {
        $import = new FingerprintLogsImport($companyId);

        DB::beginTransaction();

        try {
            $this->importWithDetectedReader($import, $path);

            $dates = $import->importedDates() ?: [Carbon::parse($processDate)->toDateString()];

            foreach ($dates as $date) {
                app(AttendanceEngineService::class)->processDaily($date, $companyId);
            }

            $newSnapshots = $this->loadAttendanceSnapshots($companyId, $dates);

            DB::rollBack();

            return [
                [
                    'logs' => $import->importedCount(),
                    'days' => count($dates),
                ],
                $newSnapshots,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param  array<int, string>  $dates
     * @return array<string, array<string, mixed>>
     */
    private function loadAttendanceSnapshots(int $companyId, array $dates): array
    {
        if ($dates === []) {
            return [];
        }

        $rows = Attendance::query()
            ->with('employee')
            ->where('company_id', $companyId)
            ->where(function ($query) use ($dates): void {
                foreach ($dates as $date) {
                    $query->orWhereDate('work_date', $date);
                }
            })
            ->get();

        $snapshots = [];

        foreach ($rows as $attendance) {
            $snapshots[$this->attendanceKey($attendance->employee_id, $attendance->work_date->toDateString())] = $this->snapshotAttendance($attendance);
        }

        return $snapshots;
    }

    /**
     * @param  array<string, array<string, mixed>>  $oldSnapshots
     * @param  array<string, array<string, mixed>>  $newSnapshots
     * @return array<int, array<string, mixed>>
     */
    private function buildConflicts(array $oldSnapshots, array $newSnapshots): array
    {
        $conflicts = [];
        $keys = array_unique(array_merge(array_keys($oldSnapshots), array_keys($newSnapshots)));

        foreach ($keys as $key) {
            $old = $oldSnapshots[$key] ?? null;
            $new = $newSnapshots[$key] ?? null;

            if (! $old || ! $new) {
                continue;
            }

            $changes = [];

            foreach ([
                'shift_id',
                'check_in_time',
                'check_out_time',
                'total_hours',
                'late_minutes',
                'early_leave_minutes',
                'overtime_minutes',
                'overtime_approved_by',
                'overtime_approved_at',
                'is_overnight',
                'status',
                'source',
                'attendance_type',
                'notes',
            ] as $field) {
                $oldValue = $this->normalizedComparisonValue($old[$field] ?? null);
                $newValue = $this->normalizedComparisonValue($new[$field] ?? null);

                if ($oldValue !== $newValue) {
                    $changes[$field] = [
                        'old' => $old[$field] ?? null,
                        'new' => $new[$field] ?? null,
                    ];
                }
            }

            if ($changes === []) {
                continue;
            }

            $conflicts[] = [
                'key' => $key,
                'employee_name' => $new['employee_name'] ?? $old['employee_name'] ?? '-',
                'employee_code' => $new['employee_code'] ?? $old['employee_code'] ?? '-',
                'work_date' => $new['work_date'] ?? $old['work_date'] ?? '-',
                'changes' => $changes,
                'old' => $old,
                'new' => $new,
            ];
        }

        return $conflicts;
    }

    /**
     * @param  array<string, array<string, mixed>>  $snapshots
     * @param  array<int, array<string, mixed>>  $conflicts
     * @return array<string, array<string, mixed>>
     */
    private function indexSnapshots(array $snapshots, array $conflicts): array
    {
        $keys = array_map(fn (array $conflict): string => $conflict['key'], $conflicts);

        return array_intersect_key($snapshots, array_flip($keys));
    }

    private function restoreSnapshot(array $snapshot): void
    {
        Attendance::updateOrCreate(
            [
                'employee_id' => $snapshot['employee_id'],
                'work_date' => $snapshot['work_date'],
            ],
            [
                'company_id' => $snapshot['company_id'],
                'shift_id' => $snapshot['shift_id'],
                'device_id' => $snapshot['device_id'],
                'check_in_time' => $snapshot['check_in_time'],
                'check_out_time' => $snapshot['check_out_time'],
                'total_hours' => $snapshot['total_hours'],
                'late_minutes' => $snapshot['late_minutes'],
                'early_leave_minutes' => $snapshot['early_leave_minutes'],
                'overtime_minutes' => $snapshot['overtime_minutes'],
                'overtime_approved_by' => $snapshot['overtime_approved_by'],
                'overtime_approved_at' => $snapshot['overtime_approved_at'],
                'is_overnight' => $snapshot['is_overnight'],
                'status' => $snapshot['status'],
                'source' => $snapshot['source'],
                'attendance_type' => $snapshot['attendance_type'],
                'notes' => $snapshot['notes'],
            ],
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $restoreSnapshots
     * @param  array<string, string>  $decisions
     * @return array<string, mixed>
     */
    private function executeImport(Company $company, string $path, string $processDate, array $restoreSnapshots = [], array $decisions = []): array
    {
        $import = new FingerprintLogsImport((int) $company->id);

        return DB::transaction(function () use ($company, $path, $processDate, $restoreSnapshots, $decisions, $import): array {
            $this->importWithDetectedReader($import, $path);

            $dates = $import->importedDates() ?: [Carbon::parse($processDate)->toDateString()];

            foreach ($dates as $date) {
                app(AttendanceEngineService::class)->processDaily($date, (int) $company->id);
            }

            foreach ($restoreSnapshots as $key => $snapshot) {
                if (($decisions[$key] ?? 'keep_old') !== 'keep_old') {
                    continue;
                }

                $this->restoreSnapshot($snapshot);
            }

            return [
                'logs' => $import->importedCount(),
                'days' => count($dates),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotAttendance(Attendance $attendance): array
    {
        return [
            'employee_id' => $attendance->employee_id,
            'employee_name' => $attendance->employee?->name,
            'employee_code' => $attendance->employee?->employee_code,
            'company_id' => $attendance->company_id,
            'shift_id' => $attendance->shift_id,
            'device_id' => $attendance->device_id,
            'work_date' => $attendance->work_date?->toDateString() ?? (string) $attendance->work_date,
            'check_in_time' => $attendance->check_in_time?->format('Y-m-d H:i:s'),
            'check_out_time' => $attendance->check_out_time?->format('Y-m-d H:i:s'),
            'total_hours' => $attendance->total_hours,
            'late_minutes' => $attendance->late_minutes,
            'early_leave_minutes' => $attendance->early_leave_minutes,
            'overtime_minutes' => $attendance->overtime_minutes,
            'overtime_approved_by' => $attendance->overtime_approved_by,
            'overtime_approved_at' => $attendance->overtime_approved_at?->format('Y-m-d H:i:s'),
            'is_overnight' => (bool) $attendance->is_overnight,
            'status' => $attendance->status,
            'source' => $attendance->source,
            'attendance_type' => $attendance->attendance_type,
            'notes' => $attendance->notes,
        ];
    }

    private function attendanceKey(int $employeeId, string $workDate): string
    {
        return $employeeId . '|' . $workDate;
    }

    private function normalizedComparisonValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($value instanceof Carbon) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value === null) {
            return 'null';
        }

        return trim((string) $value);
    }

    private function resolveUploadedFilePath(mixed $file): ?string
    {
        if (is_array($file)) {
            $file = reset($file);
        }

        if (is_object($file) && method_exists($file, 'getRealPath')) {
            return $file->getRealPath() ?: null;
        }

        if (! is_string($file) || $file === '') {
            return null;
        }

        foreach ([
            storage_path('app/public/' . $file),
            storage_path('app/private/' . $file),
            Storage::disk('public')->path($file),
            Storage::disk('local')->path($file),
        ] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function importWithDetectedReader(object $import, string $path): void
    {
        $readerType = IOFactory::identify($path);

        Excel::import($import, $path, null, $readerType);
    }
}
