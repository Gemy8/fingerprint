<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HandlesPayrollApproval;
use App\Filament\Concerns\HasPagePermission;
use App\Models\Company;
use App\Models\PayrollRun;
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
use UnitEnum;

class PayrollCalculator extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPagePermission;
    use HandlesPayrollApproval;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';
    protected static ?string $navigationLabel = 'كشف المرتبات';
    protected static ?string $title = 'كشف المرتبات';
    protected string $view = 'filament.pages.payroll-calculator';

    protected static ?string $permissionName = 'payroll.view';

    public ?array $data = [];
    public ?PayrollRun $run = null;

    public function mount(): void
    {
        $now = now();

        $this->form->fill([
            'company_id' => $this->defaultCompanyId(),
            'period_start' => $now->copy()->startOfMonth()->toDateString(),
            'period_end' => $now->copy()->endOfMonth()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('فترة الحساب')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => $this->companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => $this->shouldLockCompanyField())
                            ->dehydrated()
                            ->required(),

                        DatePicker::make('period_start')->label('من')->required(),
                        DatePicker::make('period_end')->label('إلى')->required(),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function calculate(): void
    {
        abort_unless(
            auth()->user()?->hasRole('super_admin') || auth()->user()?->can('payroll.calculate'),
            403
        );

        $data = $this->form->getState();
        $company = Company::query()->findOrFail($data['company_id']);

        try {
        $this->run = app(PayrollService::class)->calculate(
            $company,
            Carbon::parse($data['period_start']),
            Carbon::parse($data['period_end']),
        );
        } catch (\App\Exceptions\PayrollRunLockedException $e) {
            // Show the existing locked run (read-only) instead of leaving the page empty.
            $this->run = PayrollRun::query()
                ->with(['company', 'items.employee.department', 'items.employee.shift', 'items.employee.shifts'])
                ->where('company_id', $company->id)
                ->where('period', Carbon::parse($data['period_start'])->format('Y-m-d').'_'.Carbon::parse($data['period_end'])->format('Y-m-d'))
                ->first();
            \Filament\Notifications\Notification::make()->title('كشف مقفل')->body($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title('تم حساب كشف المرتبات')
            ->body('الصافي: ' . number_format((float) $this->run->net_total, 2) . ' EGP')
            ->success()
            ->send();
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
}
