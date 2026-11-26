<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Services\DepartmentCostReportService;
use App\Services\PayrollService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use UnitEnum;

class DepartmentCostReports extends Page implements HasForms
{
    use HasPagePermission;
    use InteractsWithForms;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';
    protected static UnitEnum|string|null $navigationGroup = 'التقارير';
    protected static ?string $navigationLabel = 'تكلفة الأقسام';
    protected static ?string $title = 'تكلفة الأقسام';
    protected static ?string $permissionName = 'payroll.view';
    protected string $view = 'filament.pages.department-cost-reports';

    public ?array $data = [];
    public ?PayrollRun $run = null;

    public function mount(): void
    {
        $now = now();

        $this->form->fill([
            'company_id' => self::defaultCompanyId(),
            'period_start' => $now->copy()->startOfMonth()->toDateString(),
            'period_end' => $now->copy()->endOfMonth()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('فترة التقرير')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => self::companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => self::shouldLockCompanyField())
                            ->dehydrated()
                            ->required(),
                        DatePicker::make('period_start')
                            ->label('من')
                            ->required(),
                        DatePicker::make('period_end')
                            ->label('إلى')
                            ->required(),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function loadReport(): void
    {
        $data = $this->form->getState();
        $company = Company::query()->findOrFail((int) $data['company_id']);
        $period = Carbon::parse($data['period_start'])->format('Y-m-d') . '_' . Carbon::parse($data['period_end'])->format('Y-m-d');

        $this->run = PayrollRun::query()
            ->with(['company', 'items.employee.department'])
            ->where('company_id', $company->id)
            ->where('period', $period)
            ->first();

        if (! $this->run) {
            Notification::make()
                ->title('لا يوجد كشف محفوظ لهذه الفترة')
                ->body('يمكنك إعادة الحساب إذا كانت لديك الصلاحية.')
                ->warning()
                ->send();
        }
    }

    public function recalculateReport(): void
    {
        abort_unless(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('payroll.calculate'), 403);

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
            ->title('تم تحديث تقرير تكلفة الأقسام')
            ->success()
            ->send();
    }

    public function rows(): Collection
    {
        if (! $this->run) {
            return collect();
        }

        return app(DepartmentCostReportService::class)->rows($this->run);
    }

    public function summary(): array
    {
        return app(DepartmentCostReportService::class)->summary($this->rows());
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

        return match ($type) {
            'excel' => route('department-cost-reports.excel', ['run' => $this->run->id]),
            'pdf' => route('department-cost-reports.print', ['run' => $this->run->id, 'mode' => 'pdf']),
            'image' => route('department-cost-reports.print', ['run' => $this->run->id, 'mode' => 'image']),
            default => route('department-cost-reports.print', ['run' => $this->run->id, 'mode' => 'print']),
        };
    }
}
