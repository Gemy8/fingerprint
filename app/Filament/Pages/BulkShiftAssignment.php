<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\Shift;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use UnitEnum;

class BulkShiftAssignment extends Page implements HasForms
{
    use InteractsWithForms;
    use ResolvesCompanyField;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static UnitEnum|string|null $navigationGroup = 'التهيئة';

    protected static ?string $navigationLabel = 'تعيين ورديات جماعي';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'bulk-shift-assignment';

    protected static ?string $title = 'تعيين ورديات جماعي';

    protected ?string $heading = 'تعيين ورديات جماعي';

    protected ?string $subheading = 'عيّن وردية واحدة لعدة موظفين دفعة واحدة في تواريخ تختارها من التقويم.';

    protected string $view = 'filament.pages.bulk-shift-assignment';

    public ?array $data = [];

    /**
     * الصفحة دي بتكتب تعيينات ورديات، فمش ينفع تفتح بصلاحية عرض.
     *
     * نفس منطق HasPagePermission: السوبر أدمن بيعدي، وغيره لازم يكون معاه
     * shifts.manage (إدارة الورديات) أو employees.manage (إدارة الموظفين).
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('shifts.manage') || $user->can('employees.manage');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->form->fill([
            'company_id' => static::defaultCompanyId(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('١. الشركة')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => static::companyOptions())
                            ->searchable()
                            ->disabled(fn (): bool => static::shouldLockCompanyField())
                            ->dehydrated()
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('employee_ids', []))
                            ->required(),
                    ])
                    ->columns(1),

                Section::make('٢. اختيار الموظفين')
                    ->description('ابحث بالاسم أو رشّح حسب القسم، ثم علّم على الموظفين. يوجد مربع "تحديد الكل" أعلى القائمة.')
                    ->schema([
                        Select::make('department_id')
                            ->label('ترشيح حسب القسم')
                            ->placeholder('كل الأقسام')
                            ->options(fn (callable $get): array => Department::query()
                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->live()
                            ->afterStateUpdated(fn (callable $set) => $set('employee_ids', []))
                            ->dehydrated(false),

                        CheckboxList::make('employee_ids')
                            ->label('الموظفون')
                            ->options(fn (callable $get): array => Employee::query()
                                ->when($get('company_id'), fn ($query, $companyId) => $query->where('company_id', $companyId))
                                ->when($get('department_id'), fn ($query, $departmentId) => $query->where('department_id', $departmentId))
                                ->where('status', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(['default' => 2, 'md' => 3, 'xl' => 4])
                            ->required(),
                    ])
                    ->columns(1),

                Section::make('٣. الوردية والتواريخ')
                    ->description('اختر الوردية ثم علّم على التواريخ المطلوبة من التقويم؛ يمكن التنقل بين الشهور.')
                    ->schema([
                        Select::make('shift_id')
                            ->label('الوردية')
                            ->options(fn (callable $get): array => static::shiftOptions($get('company_id')))
                            ->searchable()
                            ->preload()
                            ->required(),

                        ViewField::make('dates')
                            ->label('التواريخ')
                            ->view('filament.forms.components.multi-date-calendar')
                            ->default([])
                            ->required()
                            ->rules([
                                fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                    if (! is_array($value) || count($value) === 0) {
                                        $fail('اختر تاريخًا واحدًا على الأقل من التقويم.');
                                    }
                                },
                            ]),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function assign(): void
    {
        $data = $this->form->getState();

        $companyId = (int) ($data['company_id'] ?? 0);

        $shift = Shift::query()
            ->whereKey((int) ($data['shift_id'] ?? 0))
            ->where('company_id', $companyId)
            ->first();

        if (! $shift) {
            Notification::make()
                ->title('تعذر التعيين')
                ->body('الوردية المختارة غير تابعة لهذه الشركة.')
                ->danger()
                ->send();

            return;
        }

        $dates = collect($data['dates'] ?? [])
            ->map(fn ($date) => Carbon::parse($date)->startOfDay())
            ->unique(fn (Carbon $date) => $date->toDateString())
            ->sortBy(fn (Carbon $date) => $date->timestamp)
            ->values();

        $employeeIds = collect($data['employee_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        $employees = Employee::query()
            ->where('company_id', $companyId)
            ->whereIn('id', $employeeIds)
            ->with(['shiftSchedules' => fn ($query) => $query->whereNotNull('start_date')])
            ->get();

        if ($employees->isEmpty()) {
            Notification::make()
                ->title('لم يتم العثور على موظفين مطابقين')
                ->body('تأكد من اختيار موظفين تابعين لهذه الشركة.')
                ->warning()
                ->send();

            return;
        }

        $assignedCount = 0;
        $partialNames = [];
        $skippedNames = [];

        foreach ($employees as $employee) {
            $existing = $employee->shiftSchedules;

            // A date that already has a dated assignment for this employee is
            // left untouched; the rest are assigned to the new shift.
            $freeDates = $dates
                ->reject(fn (Carbon $date) => $existing->contains(
                    fn (EmployeeShiftSchedule $schedule) => EmployeeShiftSchedule::datedRangesOverlap(
                        $date, $date, $schedule->start_date, $schedule->end_date,
                    )
                ))
                ->values();

            if ($freeDates->isEmpty()) {
                $skippedNames[] = $employee->name;

                continue;
            }

            $rows = $this->datesToRanges($freeDates)
                ->map(fn (array $range) => [
                    'shift_id' => $shift->id,
                    'days' => [],
                    'start_date' => $range[0]->toDateString(),
                    'end_date' => $range[1]->toDateString(),
                ])
                ->all();

            try {
                $employee->shiftSchedules()->createMany($rows);
            } catch (\Throwable) {
                $skippedNames[] = $employee->name;

                continue;
            }

            $assignedCount++;

            if ($freeDates->count() < $dates->count()) {
                $partialNames[] = $employee->name;
            }
        }

        if ($assignedCount > 0) {
            Notification::make()
                ->title('تم التعيين بنجاح')
                ->body("تم تعيين وردية «{$shift->name}» لـ {$assignedCount} موظف في {$dates->count()} يوم. تم تفريغ التواريخ لتعيين جديد.")
                ->success()
                ->send();

            // Empty the calendar after a successful save so the same days are not
            // submitted a second time by mistake. The company, the department
            // filter, the employees and the shift stay as they are.
            $this->data['dates'] = [];
        }

        if ($partialNames !== []) {
            Notification::make()
                ->title('تعيين جزئى: تواريخ معيّنة مسبقًا')
                ->body('تم تجاوز التواريخ المتداخلة فقط لـ: '.$this->nameList($partialNames))
                ->warning()
                ->persistent()
                ->send();
        }

        if ($skippedNames !== []) {
            Notification::make()
                ->title('تم تجاوز بعض الموظفين')
                ->body('كل التواريخ المحددة معيّنة لهم مسبقًا: '.$this->nameList($skippedNames))
                ->danger()
                ->persistent()
                ->send();
        }
    }

    /**
     * Merge contiguous selected dates into [start, end] ranges so a long
     * selection is stored as a few dated schedule rows instead of one per day.
     */
    protected function datesToRanges(Collection $dates): Collection
    {
        $ranges = [];

        foreach ($dates as $date) {
            $lastIndex = count($ranges) - 1;

            if ($lastIndex >= 0 && $ranges[$lastIndex][1]->copy()->addDay()->isSameDay($date)) {
                $ranges[$lastIndex][1] = $date;
            } else {
                $ranges[] = [$date, $date];
            }
        }

        return collect($ranges);
    }

    protected static function shiftOptions(?int $companyId): array
    {
        return Shift::query()
            ->when($companyId, fn ($query, $id) => $query->where('company_id', $id))
            ->where('status', true)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Shift $shift) => [
                $shift->id => $shift->name.' ('.Carbon::parse($shift->start_time)->format('H:i')
                    .' - '.Carbon::parse($shift->end_time)->format('H:i').')',
            ])
            ->all();
    }

    protected function nameList(array $names): string
    {
        $list = implode('، ', array_slice($names, 0, 10));

        return count($names) > 10 ? $list.' وغيرهم' : $list;
    }
}


