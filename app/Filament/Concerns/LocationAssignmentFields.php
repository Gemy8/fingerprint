<?php

namespace App\Filament\Concerns;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;

/**
 * حقول تعيين الموظفين على المواقع.
 *
 * الاتجاهين (من الموقع للموظفين، ومن الموظف للمواقع) بيستخدموا نفس الجداول
 * (employee_location + employees.location_restricted) ونفس الـ Service،
 * عشان أي تعديل من ناحية يظهر فوراً في الناحية التانية.
 */
class LocationAssignmentFields
{
    /**
     * الشركة اللي بيتبني عليها الاختيار.
     *
     * بنستدعي الـ closure بنفسنا (مش Filament اللي بينادي عليها)، فبنمرر لها
     * $get صريح — ده اللي كان ناقص وبيكسر الصفحة. ولو اتبعت رقم شركة جاهز
     * (زي اللي جاي من صف في جدول) بنستخدمه على طول.
     */
    protected static function resolveCompanyId(Closure|int|null $companyId, ?callable $get = null): int
    {
        if ($companyId instanceof Closure) {
            return (int) $companyId($get);
        }

        return (int) $companyId;
    }

    public static function employeeSection(Closure|int|null $companyId): Section
    {
        return Section::make('الموظفون المقيدون على هذا الموقع')
            ->description('الاختيار هنا يقيد الموظف على المواقع المختارة له. الموظف اللي مش مقيد ولا مكان يقدر يسجل من كل مواقع الشركة النشطة.')
            ->columns(2)
            ->columnSpanFull()
            ->schema(self::employeePicker($companyId));
    }

    /**
     * اختيار الموظفين من ناحية الموقع.
     *
     * @return array<int, mixed>
     */
    public static function employeePicker(Closure|int|null $companyId): array
    {
        return [
            Select::make('bulk_department_add')
                ->label('تحديد كل موظفي قسم')
                ->placeholder('اختر قسم لإضافته')
                ->options(fn (callable $get): array => self::departmentOptions(self::resolveCompanyId($companyId, $get)))
                ->dehydrated(false)
                ->live()
                ->helperText('يضيف كل موظفي القسم للمحددين من غير ما يشيل حد.')
                ->afterStateUpdated(function (callable $get, callable $set, $state) use ($companyId): void {
                    $departmentId = (int) $state;

                    if ($departmentId <= 0) {
                        $set('bulk_department_add', null);

                        return;
                    }

                    $ids = self::employeeIdsInDepartment(self::resolveCompanyId($companyId, $get), $departmentId);
                    $current = array_map('intval', (array) $get('employee_ids'));

                    $set('employee_ids', array_values(array_unique(array_merge($current, $ids))));
                    $set('bulk_department_add', null);
                })
                ->columnSpanFull(),

            Select::make('employee_ids')
                ->label('الموظفون المقيدون على هذا الموقع')
                ->placeholder('ابحث بالاسم أو كود الموظف')
                ->multiple()
                ->searchable()
                ->options(fn (callable $get): array => self::employeeOptions(self::resolveCompanyId($companyId, $get)))
                ->helperText('لو ألغيت التقييد عن الموظف من كل المواقع، يرجع يقدر يسجل من كل مواقع الشركة النشطة.')
                ->hintAction(
                    Action::make('clearAllEmployees')
                        ->label('إلغاء تحديد الكل')
                        ->icon('heroicon-m-x-circle')
                        ->color('gray')
                        ->link()
                        ->action(function (Set $set): void {
                            $set('employee_ids', []);
                        })
                )
                ->columnSpanFull(),
        ];
    }

    public static function locationSection(Closure|int|null $companyId): Section
    {
        return Section::make('مواقع البصمة المسموحة')
            ->description('الموظف يقدر يسجل من أي موقع من المواقع المحددة هنا. لو مفيش ولا موقع محدد، يسجل من كل مواقع الشركة النشطة.')
            ->columns(2)
            ->columnSpanFull()
            ->schema(self::locationPicker($companyId));
    }

    /**
     * اختيار المواقع من ناحية الموظف.
     *
     * @return array<int, mixed>
     */
    public static function locationPicker(Closure|int|null $companyId): array
    {
        return [
            Select::make('bulk_location_add')
                ->label('تحديد كل مواقع الشركة')
                ->placeholder('أضف كل المواقع النشطة')
                ->options(['all' => 'كل المواقع النشطة'])
                ->dehydrated(false)
                ->live()
                ->helperText('يضيف كل مواقع الشركة النشطة للمحدد من غير ما يشيل حد.')
                ->afterStateUpdated(function (callable $get, callable $set, $state) use ($companyId): void {
                    if (blank($state)) {
                        return;
                    }

                    $ids = self::companyLocationIds(self::resolveCompanyId($companyId, $get));
                    $current = array_map('intval', (array) $get('location_ids'));

                    $set('location_ids', array_values(array_unique(array_merge($current, $ids))));
                    $set('bulk_location_add', null);
                })
                ->columnSpanFull(),

            Select::make('location_ids')
                ->label('المواقع المسموحة للموظف')
                ->placeholder('ابحث باسم الموقع')
                ->multiple()
                ->searchable()
                ->options(fn (callable $get): array => self::locationOptions(self::resolveCompanyId($companyId, $get)))
                ->helperText('ممكن تحدد أكثر من موقع. الموظف يقدر يسجل الحضور من موقع والانصراف من موقع تاني.')
                ->hintAction(
                    Action::make('clearAllLocations')
                        ->label('إلغاء تحديد الكل')
                        ->icon('heroicon-m-x-circle')
                        ->color('gray')
                        ->link()
                        ->action(function (Set $set): void {
                            $set('location_ids', []);
                        })
                )
                ->columnSpanFull(),
        ];
    }

    /**
     * خيارات الموظفين مجمّعة بالقسم، والاسم معاه الكود عشان البحث يلاقي الاتنين.
     * الموظفون غير النشطين بيظهروا بالعلامة دي عشان التقييد القديم يفضل ظاهر وقابل للتعديل.
     *
     * @return array<string, array<int, string>>
     */
    public static function employeeOptions(mixed $companyId): array
    {
        $companyId = (int) $companyId;

        if ($companyId <= 0) {
            return [];
        }

        $employees = Employee::query()
            ->where('company_id', $companyId)
            ->with('department:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'employee_code', 'department_id', 'status']);

        $grouped = [];

        foreach ($employees as $employee) {
            $group = $employee->department?->name ?: 'بدون قسم';
            $label = $employee->name . ' — ' . $employee->employee_code;

            if (! $employee->status) {
                $label .= ' (غير نشط)';
            }

            $grouped[$group][(int) $employee->id] = $label;
        }

        ksort($grouped);

        return $grouped;
    }

    /**
     * خيارات المواقع مجمّعة بالنشط وغير النشط.
     *
     * @return array<string, array<int, string>>
     */
    public static function locationOptions(mixed $companyId): array
    {
        $companyId = (int) $companyId;

        if ($companyId <= 0) {
            return [];
        }

        $locations = Location::query()
            ->where('company_id', $companyId)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        $grouped = [];

        foreach ($locations as $location) {
            $group = $location->is_active ? 'مواقع نشطة' : 'مواقع غير نشطة';
            $grouped[$group][(int) $location->id] = $location->name;
        }

        return $grouped;
    }

    /** @return array<int, string> */
    public static function departmentOptions(mixed $companyId): array
    {
        $companyId = (int) $companyId;

        if ($companyId <= 0) {
            return [];
        }

        return Department::query()
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array<int, int> */
    public static function employeeIdsInDepartment(int $companyId, int $departmentId): array
    {
        if ($companyId <= 0 || $departmentId <= 0) {
            return [];
        }

        return Employee::query()
            ->where('company_id', $companyId)
            ->where('department_id', $departmentId)
            ->where('status', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** @return array<int, int> */
    public static function companyLocationIds(mixed $companyId): array
    {
        $companyId = (int) $companyId;

        if ($companyId <= 0) {
            return [];
        }

        return Location::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
