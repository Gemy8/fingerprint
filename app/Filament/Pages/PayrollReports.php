<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HandlesPayrollApproval;
use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Company;
use App\Models\Department;
use App\Models\PayrollRun;
use App\Models\Shift;
use App\Services\PayrollReportService;
use App\Services\PayrollService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use UnitEnum;

class PayrollReports extends Page implements HasForms
{
    use HasPagePermission;
    use HandlesPayrollApproval;
    use InteractsWithForms;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';
    protected static UnitEnum|string|null $navigationGroup = 'التقارير';
    protected static ?string $navigationLabel = 'تقارير المرتبات';
    protected static ?string $title = 'تقارير المرتبات';
    protected static ?string $permissionName = 'payroll.view';

    protected string $view = 'filament.pages.payroll-reports';

    public ?array $data = [];
    public ?PayrollRun $run = null;

    public function mount(): void
    {
        $now = now();
        $companyId = self::defaultCompanyId();

        $this->form->fill([
            'company_id' => $companyId,
            'period_start' => $now->copy()->startOfMonth()->toDateString(),
            'period_end' => $now->copy()->endOfMonth()->toDateString(),
            'department_id' => null,
            'shift_id' => null,
            'employee_query' => null,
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
                            ->live()
                            ->required(),

                        DatePicker::make('period_start')
                            ->label('من')
                            ->required(),

                        DatePicker::make('period_end')
                            ->label('إلى')
                            ->required(),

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

                        TextInput::make('employee_query')
                            ->label('بحث موظف')
                            ->placeholder('الاسم أو الكود أو كود البصمة'),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function loadReport(): void
    {
        $data = $this->form->getState();
        $company = Company::query()->findOrFail((int) $data['company_id']);
        $period = $this->periodKey($data);

        $this->run = PayrollRun::query()
            ->with(['company', 'items.employee.department', 'items.employee.shift', 'items.employee.shifts'])
            ->where('company_id', $company->id)
            ->where('period', $period)
            ->first();

        if (! $this->run) {
            Notification::make()
                ->title('لا يوجد كشف محفوظ لهذه الفترة')
                ->body('استخدم إعادة الحساب إذا كنت تملك صلاحية حساب المرتبات.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('تم تحميل التقرير')
            ->success()
            ->send();
    }

    public function recalculateReport(): void
    {
        abort_unless($this->canRecalculate(), 403);

        $data = $this->form->getState();
        $company = Company::query()->findOrFail((int) $data['company_id']);

        try {
        $this->run = app(PayrollService::class)->calculate(
            $company,
            Carbon::parse($data['period_start']),
            Carbon::parse($data['period_end']),
        );
        } catch (\App\Exceptions\PayrollRunLockedException $e) {
            \Filament\Notifications\Notification::make()->title('كشف مقفل')->body($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title('تم تحديث تقرير المرتبات')
            ->body('صافي الفترة: ' . number_format((float) $this->run->net_total, 2) . ' EGP')
            ->success()
            ->send();
    }

    public function filteredItems(): Collection
    {
        if (! $this->run) {
            return collect();
        }

        return app(PayrollReportService::class)->filterRunItems($this->run, $this->data ?? []);
    }

    public function reportSummary(): array
    {
        return app(PayrollReportService::class)->summarize($this->filteredItems());
    }

    public function canRecalculate(): bool
    {
        return auth()->user()?->hasRole('super_admin') || auth()->user()?->can('payroll.calculate');
    }

    public function exportUrl(string $type): ?string
    {
        if (! $this->run) {
            return null;
        }

        $params = array_filter([
            'department_id' => $this->data['department_id'] ?? null,
            'shift_id' => $this->data['shift_id'] ?? null,
            'employee_query' => $this->data['employee_query'] ?? null,
        ], fn ($value) => ! is_null($value) && $value !== '');

        return match ($type) {
            'excel' => route('payroll-reports.excel', ['run' => $this->run->id] + $params),
            'pdf' => route('payroll-reports.print', ['run' => $this->run->id, 'mode' => 'pdf'] + $params),
            'image' => route('payroll-reports.print', ['run' => $this->run->id, 'mode' => 'image'] + $params),
            default => route('payroll-reports.print', ['run' => $this->run->id, 'mode' => 'print'] + $params),
        };
    }

    private function periodKey(array $data): string
    {
        return Carbon::parse($data['period_start'])->format('Y-m-d') . '_' . Carbon::parse($data['period_end'])->format('Y-m-d');
    }
}
