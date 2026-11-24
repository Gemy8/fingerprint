<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Company;
use App\Models\Department;
use App\Services\LoanSummaryReportService;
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

class LoanReports extends Page implements HasForms
{
    use HasPagePermission;
    use InteractsWithForms;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static UnitEnum|string|null $navigationGroup = 'التقارير';
    protected static ?string $navigationLabel = 'تقارير السلف';
    protected static ?string $title = 'تقارير السلف';
    protected static ?string $permissionName = 'loans.manage';
    protected string $view = 'filament.pages.loan-reports';

    public ?array $data = [];
    public bool $loaded = false;

    public function mount(): void
    {
        $this->form->fill([
            'company_id' => self::defaultCompanyId(),
            'department_id' => null,
            'employee_query' => null,
            'as_of_date' => now()->toDateString(),
            'active_only' => true,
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
                        DatePicker::make('as_of_date')
                            ->label('حتى تاريخ')
                            ->required(),
                        Select::make('department_id')
                            ->label('القسم')
                            ->options(fn ($get) => Department::query()
                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                ->pluck('name', 'id'))
                            ->searchable(),
                        TextInput::make('employee_query')
                            ->label('بحث موظف')
                            ->placeholder('الاسم أو كود الموظف'),
                        Toggle::make('active_only')
                            ->label('السلف النشطة فقط')
                            ->default(true),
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

        return app(LoanSummaryReportService::class)->rows($this->data ?? []);
    }

    public function summary(): array
    {
        return app(LoanSummaryReportService::class)->summary($this->rows());
    }

    public function exportUrl(string $type): ?string
    {
        if (! $this->loaded) {
            return null;
        }

        $params = array_filter([
            'company_id' => $this->data['company_id'] ?? null,
            'department_id' => $this->data['department_id'] ?? null,
            'employee_query' => $this->data['employee_query'] ?? null,
            'as_of_date' => $this->data['as_of_date'] ?? null,
            'active_only' => Arr::get($this->data, 'active_only', true) ? 1 : null,
        ], fn ($value) => ! is_null($value) && $value !== '');

        return match ($type) {
            'excel' => route('loan-reports.excel', $params),
            'pdf' => route('loan-reports.print', $params + ['mode' => 'pdf']),
            'image' => route('loan-reports.print', $params + ['mode' => 'image']),
            default => route('loan-reports.print', $params + ['mode' => 'print']),
        };
    }
}
