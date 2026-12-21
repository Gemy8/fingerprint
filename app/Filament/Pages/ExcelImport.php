<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Imports\FingerprintLogsImport;
use App\Imports\FingerprintLogsPreviewImport;
use App\Imports\Support\RawBiffRows;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Company;
use App\Models\FingerprintLog;
use App\Services\AttendanceAuditService;
use App\Services\AttendanceEngineService;
use App\Services\SubscriptionService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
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
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Html;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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

    /** @var array<int, array{row: int, column: string, value: string}> */
    private array $lastInvalidRows = [];

    public function mount(): void
    {
        $this->form->fill([
            'company_id' => $this->defaultCompanyId(),
            'process_date' => now()->toDateString(),
            'replace_existing' => true,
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

                        Toggle::make('replace_existing')
                            ->label('استبدال بيانات اليوم قبل الاستيراد')
                            ->helperText('مفعّل: أيام الملف هتتمسح وتتكتب من جديد. غير مفعّل: البصمات هتتضاف بس، والتعارضات هتظهر للمراجعة.')
                            ->default(true)
                            ->columnSpanFull(),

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
        try {
            $this->runAttendanceFile();
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('تعذر استيراد الملف')
                ->body($this->importErrorMessage($exception))
                ->danger()
                ->send();
        }
    }

    private function runAttendanceFile(): void
    {
        $data = $this->form->getState();
        $company = Company::query()->findOrFail((int) ($data['company_id'] ?? 0));
        app(SubscriptionService::class)->ensureWithinEmployeeLimitForAttendance($company);

        $path = $this->resolveUploadedFilePath($data['file'] ?? null);

        if (! $path) {
            throw new \RuntimeException('الملف المرفوع مش موجود. ارفعه تاني وجرب.');
        }

        $processDate = (string) ($data['process_date'] ?? now()->toDateString());
        $replace = (bool) ($data['replace_existing'] ?? true);

        if ($this->importPreview === null) {
            $this->prepareImportPreview($company, $path, $processDate, $replace);

            return;
        }

        $this->applyImport($company, $path, $processDate, $replace);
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

    private function prepareImportPreview(Company $company, string $path, string $processDate, bool $replace = true): void
    {
        [$dates, $importedCount] = $this->detectImportedDates($path);

        if ($dates === []) {
            $dates = [Carbon::parse($processDate)->toDateString()];
        }

        $oldSnapshots = $this->loadAttendanceSnapshots($company->id, $dates);
        [$summary, $newSnapshots] = $this->simulateImport($company->id, $path, $processDate);
        $conflicts = $this->buildConflicts($oldSnapshots, $newSnapshots);
        $replacement = $this->replacementCounts($company->id, $dates);

        // الاستيراد مبقاش بيتنفذ تلقائياً: لازم يعدي على خطوة تأكيد واحدة
        // بتوضح الأيام اللي هتتأثر وعدد الصفوف والبصمات اللي هتتستبدل.
        $this->importPreview = [
            'dates' => $dates,
            'summary' => $summary,
            'conflicts' => $conflicts,
            'replacement' => $replacement,
            'replace' => $replace,
        ];

        $this->importSnapshots = $this->indexSnapshots($oldSnapshots, $conflicts);
        $this->importDecisions = [];

        foreach ($conflicts as $conflict) {
            $this->importDecisions[$conflict['key']] = 'keep_old';
        }

        $this->lastImportSummary = null;

        Notification::make()
            ->title('راجع الاستيراد قبل التنفيذ')
            ->body(
                'الملف فيه ' . $importedCount . ' بصمة على ' . count($dates) . ' يوم. '
                . ($replace
                    ? 'هيتم استبدال ' . $replacement['attendance_rows'] . ' صف حضور و ' . $replacement['punch_rows'] . ' بصمة محفوظة على نفس الأيام. '
                    : 'مفيش استبدال: البصمات هتتضاف فقط. ')
                . (count($conflicts) > 0
                    ? 'وفيه ' . count($conflicts) . ' سجل مختلف محتاج قرار.'
                    : 'مفيش تعارضات.')
            )
            ->warning()
            ->send();

        $this->notifySkippedRows();
    }

    /**
     * كم صف هيتأثر لو اخترنا الاستبدال.
     *
     * @param  array<int, string>  $dates
     * @return array{attendance_rows: int, punch_rows: int}
     */
    private function replacementCounts(int $companyId, array $dates): array
    {
        if ($dates === []) {
            return ['attendance_rows' => 0, 'punch_rows' => 0];
        }

        $attendanceRows = Attendance::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('work_date', $dates)
            ->count();

        $punchRows = FingerprintLog::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where(function ($query) use ($dates): void {
                foreach ($dates as $date) {
                    $query->orWhereBetween('punch_time', [$date . ' 00:00:00', $date . ' 23:59:59']);
                }
            })
            ->count();

        return ['attendance_rows' => $attendanceRows, 'punch_rows' => $punchRows];
    }

    private function applyImport(Company $company, string $path, string $processDate, bool $replace = true): void
    {
        if (! $this->importPreview) {
            $this->prepareImportPreview($company, $path, $processDate, $replace);

            return;
        }

        $preview = $this->importPreview;

        $result = $this->executeImport(
            $company,
            $path,
            $processDate,
            $replace ? $this->importSnapshots : [],
            $this->importDecisions,
            $replace,
        );

        $this->lastImportSummary = $result;
        $this->importPreview = null;
        $this->importSnapshots = [];
        $this->importDecisions = [];

        app(AttendanceAuditService::class)->record(
            AttendanceAudit::ACTION_IMPORTED,
            null,
            [],
            [
                'file' => basename($path),
                'dates' => $preview['dates'] ?? [],
                'logs' => $result['logs'] ?? 0,
                'attendance_rows' => $preview['replacement']['attendance_rows'] ?? 0,
                'punch_rows' => $preview['replacement']['punch_rows'] ?? 0,
                'conflicts' => count($preview['conflicts'] ?? []),
                'replace' => $replace,
            ],
            (int) $company->id,
        );

        Notification::make()
            ->title('تم تطبيق الاستيراد')
            ->body('تم استيراد ' . ($result['logs'] ?? 0) . ' بصمة على ' . ($result['days'] ?? 0) . ' يوم.')
            ->success()
            ->send();

        $this->notifySkippedRows();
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
    private function executeImport(Company $company, string $path, string $processDate, array $restoreSnapshots = [], array $decisions = [], bool $replace = true): array
    {
        $import = new FingerprintLogsImport((int) $company->id, $replace, auth()->id());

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
                'replaced_attendance_rows' => $import->deletedAttendances(),
                'replaced_punch_rows' => $import->deletedPunches(),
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
        $this->lastInvalidRows = [];

        $format = $this->detectFileFormat($path);

        if ($format === 'binary-xls') {
            $rows = RawBiffRows::read($path);

            if ($rows === null) {
                throw new \RuntimeException($this->unsupportedFileMessage());
            }

            if (! method_exists($import, 'collection')) {
                throw new \RuntimeException($this->unsupportedFileMessage());
            }

            $import->collection(collect($rows)->map(fn ($row) => collect(is_array($row) ? $row : [])));
            $this->rememberInvalidRows($import);

            return;
        }

        if ($format === 'text') {
            $convertedPath = $this->convertTextFileToXlsx($path);

            if ($convertedPath === null) {
                throw new \RuntimeException($this->unsupportedFileMessage());
            }

            try {
                Excel::import($import, $convertedPath, null, 'Xlsx');
            } finally {
                @unlink($convertedPath);
            }

            $this->rememberInvalidRows($import);

            return;
        }

        $readerType = $this->detectReaderType($path);

        if ($readerType === null) {
            throw new \RuntimeException($this->unsupportedFileMessage());
        }

        Excel::import($import, $path, null, $readerType);
        $this->rememberInvalidRows($import);
    }

    private function detectFileFormat(string $path): string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return 'unknown';
        }

        $head = (string) fread($handle, 8);
        fclose($handle);

        if (str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return 'ole';
        }

        if (str_starts_with($head, "PK\x03\x04")) {
            return 'zip';
        }

        if (in_array(substr($head, 0, 2), ["\x09\x08", "\x09\x04", "\x09\x02", "\x09\x00"], true)) {
            return 'binary-xls';
        }

        if (str_starts_with($head, "\xFF\xFE") || str_starts_with($head, "\xFE\xFF")) {
            return 'text';
        }

        $sample = (string) @file_get_contents($path, false, null, 0, 4096);

        if ($sample === '' || preg_match('/[\x00-\x08\x0E-\x1F]/', $sample) === 1) {
            return 'unknown';
        }

        return 'text';
    }

    private function detectReaderType(string $path): ?string
    {
        foreach (['Xlsx', 'Xls', 'Ods'] as $readerType) {
            try {
                $reader = IOFactory::createReader($readerType);

                if ($reader->canRead($path)) {
                    return $readerType;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    private function convertTextFileToXlsx(string $path): ?string
    {
        $contents = (string) @file_get_contents($path);

        if ($contents === '') {
            return null;
        }

        if (str_starts_with($contents, "\xFF\xFE") || str_starts_with($contents, "\xFE\xFF")) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'UTF-16');
        } elseif (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1256');
        }

        $sourcePath = tempnam(sys_get_temp_dir(), 'fpimportsrc');

        if ($sourcePath === false) {
            return null;
        }

        file_put_contents($sourcePath, $contents);

        try {
            if (stripos($contents, '<table') !== false || stripos($contents, '<html') !== false) {
                $reader = new Html();
            } else {
                $reader = new Csv();
                $reader->setInputEncoding('UTF-8');
                $reader->setDelimiter($this->sniffDelimiter($contents));
            }

            $spreadsheet = $reader->load($sourcePath);
            $targetPath = tempnam(sys_get_temp_dir(), 'fpimportxlsx');

            if ($targetPath === false) {
                return null;
            }

            @unlink($targetPath);
            $targetPath .= '.xlsx';

            (new Xlsx($spreadsheet))->save($targetPath);
            $spreadsheet->disconnectWorksheets();

            return $targetPath;
        } catch (\Throwable) {
            return null;
        } finally {
            @unlink($sourcePath);
        }
    }

    private function sniffDelimiter(string $contents): string
    {
        $line = strtok($contents, "\n");
        $line = $line === false ? '' : $line;

        $candidates = [
            "\t" => substr_count($line, "\t"),
            ';' => substr_count($line, ';'),
            ',' => substr_count($line, ','),
            '|' => substr_count($line, '|'),
        ];

        arsort($candidates);
        $best = array_key_first($candidates);

        return ($candidates[$best] ?? 0) > 0 ? (string) $best : ',';
    }

    private function rememberInvalidRows(object $import): void
    {
        $this->lastInvalidRows = method_exists($import, 'invalidRows') ? (array) $import->invalidRows() : [];
    }

    private function notifySkippedRows(): void
    {
        if ($this->lastInvalidRows === []) {
            return;
        }

        $samples = [];

        foreach (array_slice($this->lastInvalidRows, 0, 5) as $invalidRow) {
            $samples[] = 'صف ' . ($invalidRow['row'] ?? '-')
                . ' عمود ' . ($invalidRow['column'] ?? '-')
                . ': ' . ($invalidRow['value'] ?? '-');
        }

        $body = 'تم تجاهل ' . count($this->lastInvalidRows) . ' صف لأن قيمة الوقت/التاريخ فيه مش واضحة ('
            . implode(' | ', $samples) . ').';

        if (count($this->lastInvalidRows) > 5) {
            $body .= ' وفي صفوف تانية كمان.';
        }

        Notification::make()
            ->title('صفوف لم يتم استيرادها')
            ->body($body)
            ->warning()
            ->send();
    }

    private function unsupportedFileMessage(): string
    {
        return 'الملف ده مش مقروء كملف Excel. لو طالع من جهاز البصمة، افتحه في Excel واعمله Save As بصيغة xlsx وارفعه تاني.';
    }

    private function importErrorMessage(\Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        if ($message === '') {
            $message = 'حصل خطأ غير متوقع أثناء قراءة الملف.';
        }

        if (mb_strlen($message) > 300) {
            $message = mb_substr($message, 0, 300) . '...';
        }

        return $message;
    }
}


