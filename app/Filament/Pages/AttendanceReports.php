<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Models\Company;
use App\Models\Department;
use App\Models\Shift;
use App\Services\AttendanceDailyReportService;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use UnitEnum;

class AttendanceReports extends Page implements HasForms
{
    use HasPagePermission;
    use InteractsWithForms;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static UnitEnum|string|null $navigationGroup = 'التقارير';
    protected static ?string $navigationLabel = 'تقارير الحضور';
    protected static ?string $title = 'تقارير الحضور';
    protected static ?string $permissionName = 'attendance.view';
    protected string $view = 'filament.pages.attendance-reports';

    public ?array $data = [];
    public bool $loaded = false;

    public function mount(): void
    {
        $today = now()->toDateString();

        $this->form->fill([
            'company_id' => self::defaultCompanyId(),
            'report_type' => 'daily',
            'work_date' => $today,
            'period_start' => $today,
            'period_end' => $today,
            'department_id' => null,
            'shift_id' => null,
            'status' => '',
            'employee_query' => null,
            'exceptions_only' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('فلاتر التقرير')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => self::companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => self::shouldLockCompanyField())
                            ->dehydrated()
                            ->required()
                            ->live(),

                        Select::make('report_type')
                            ->label('نوع التقرير')
                            ->options([
                                'daily' => 'يومي',
                                'range' => 'لفترة',
                            ])
                            ->default('daily')
                            ->live()
                            ->required(),

                        DatePicker::make('work_date')
                            ->label('التاريخ')
                            ->visible(fn ($get): bool => $get('report_type') !== 'range')
                            ->required(fn ($get): bool => $get('report_type') !== 'range'),

                        DatePicker::make('period_start')
                            ->label('من')
                            ->visible(fn ($get): bool => $get('report_type') === 'range')
                            ->required(fn ($get): bool => $get('report_type') === 'range'),

                        DatePicker::make('period_end')
                            ->label('إلى')
                            ->visible(fn ($get): bool => $get('report_type') === 'range')
                            ->required(fn ($get): bool => $get('report_type') === 'range'),

                        Select::make('department_id')
                            ->label('القسم')
                            ->options(fn ($get) => Department::query()
                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                ->pluck('name', 'id'))
                            ->searchable(),

                        Select::make('shift_id')
                            ->label('الوردية')
                            ->options(fn ($get) => Shift::query()
                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                ->pluck('name', 'id'))
                            ->searchable(),

                        Select::make('status')
                            ->label('الحالة')
                            ->options([
                                '' => 'الكل',
                                'present' => 'حاضر',
                                'late' => 'متأخر',
                                'absent' => 'غائب',
                                'missing_check_in' => 'لا توجد بصمة دخول',
                                'missing_check_out' => 'لا توجد بصمة خروج',
                                'wrong_shift' => 'وردية غير مطابقة',
                                'leave' => 'إجازة',
                                'rejected_leave' => 'إجازة مرفوضة',
                                'off_day' => 'راحة',
                                'holiday' => 'إجازة رسمية',
                            ])
                            ->default(''),

                        TextInput::make('employee_query')
                            ->label('بحث موظف')
                            ->placeholder('الاسم أو الكود أو كود البصمة'),

                        Toggle::make('exceptions_only')
                            ->label('الاستثناءات فقط')
                            ->default(false),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function loadReport(): void
    {
        $this->loaded = true;
    }

    public function rows(): Collection
    {
        if (! $this->loaded) {
            return collect();
        }

        return app(AttendanceDailyReportService::class)->rows($this->data ?? []);
    }

    public function summary(): array
    {
        return app(AttendanceDailyReportService::class)->summary($this->rows());
    }

    public function statusLabel(string $status): string
    {
        return app(AttendanceDailyReportService::class)->statusLabel($status);
    }

    public function periodLabel(): string
    {
        return app(AttendanceDailyReportService::class)->periodLabel($this->data ?? []);
    }

    public function exportUrl(string $type): ?string
    {
        if (! $this->loaded) {
            return null;
        }

        $params = array_filter([
            'company_id' => $this->data['company_id'] ?? null,
            'report_type' => $this->data['report_type'] ?? 'daily',
            'work_date' => $this->data['work_date'] ?? null,
            'period_start' => $this->data['period_start'] ?? null,
            'period_end' => $this->data['period_end'] ?? null,
            'department_id' => $this->data['department_id'] ?? null,
            'shift_id' => $this->data['shift_id'] ?? null,
            'status' => $this->data['status'] ?? '',
            'employee_query' => $this->data['employee_query'] ?? null,
            'exceptions_only' => Arr::get($this->data, 'exceptions_only', false) ? 1 : null,
        ], fn ($value) => ! is_null($value) && $value !== '');

        return match ($type) {
            'excel' => route('attendance-reports.excel', $params),
            'pdf' => route('attendance-reports.print', $params + ['mode' => 'pdf']),
            'image' => route('attendance-reports.print', $params + ['mode' => 'image']),
            default => route('attendance-reports.print', $params + ['mode' => 'print']),
        };
    }

    public function officialHolidayCreateUrl(): ?string
    {
        $data = $this->data ?? [];
        $companyId = (int) ($data['company_id'] ?? self::defaultCompanyId() ?? 0);
        $holidayDate = $data['work_date'] ?? now()->toDateString();

        if ($companyId <= 0) {
            return null;
        }

        return OfficialHolidayResource::getUrl('create', [
            'company_id' => $companyId,
            'holiday_date' => $holidayDate,
        ]);
    }

    public function canManageOfficialHolidays(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->hasRole('super_admin') || $user?->can('official_holidays.manage'));
    }
}
