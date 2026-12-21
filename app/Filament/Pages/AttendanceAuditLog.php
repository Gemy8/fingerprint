<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Models\AttendanceAudit;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * سجل التعديلات: مين عدّل أو حذف بصمة، ومين استورد ملف، ومين عمل مزامنة،
 * ومين اعتمد أو رفض بصمة موقع — مع القيمة قبل وبعد والـ IP.
 */
class AttendanceAuditLog extends Page implements HasTable
{
    use HasPagePermission;
    use InteractsWithTable;

    protected string $view = 'filament.pages.attendance-audit-log';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static UnitEnum|string|null $navigationGroup = 'التشغيل';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'سجل التعديلات';

    protected static ?string $title = 'سجل التعديلات';

    protected static ?string $permissionName = 'employees.manage';

    public function table(Table $table): Table
    {
        return $table
            ->query(static::scopedQuery())
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('الوقت')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('actor.name')
                    ->label('بواسطة')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('action')
                    ->label('العملية')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AttendanceAudit::actionLabels()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => AttendanceAudit::actionColors()[$state] ?? 'gray'),

                TextColumn::make('employee_name')
                    ->label('الموظف')
                    ->searchable()
                    ->placeholder('—'),

                TextColumn::make('detail')
                    ->label('التفاصيل')
                    ->state(fn (AttendanceAudit $record): string => self::describe($record))
                    ->wrap(),

                TextColumn::make('ip')
                    ->label('IP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('created_at')
                    ->label('الفترة')
                    ->form([
                        DatePicker::make('from')->label('من تاريخ'),
                        DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->where('created_at', '>=', $date . ' 00:00:00'))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->where('created_at', '<=', $date . ' 23:59:59'))),

                SelectFilter::make('action')
                    ->label('العملية')
                    ->options(AttendanceAudit::actionLabels()),
            ])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('لا توجد تعديلات مسجلة بعد')
            ->emptyStateDescription('أول تعديل أو استيراد أو اعتماد بصمة هيظهر هنا.');
    }

    /** وصف مقروء لسطر السجل. */
    public static function describe(AttendanceAudit $record): string
    {
        $old = (array) ($record->old_values ?? []);
        $new = (array) ($record->new_values ?? []);

        if ($record->action === AttendanceAudit::ACTION_IMPORTED) {
            $dates = (array) ($new['dates'] ?? []);

            return 'ملف: ' . ($new['file'] ?? '—')
                . ' — أيام: ' . count($dates) . (($dates === []) ? '' : ' (' . implode('، ', array_slice($dates, 0, 5)) . ')')
                . ' — بصمات مستوردة: ' . (int) ($new['logs'] ?? 0)
                . ' — صفوف حضور متأثرة: ' . (int) ($new['attendance_rows'] ?? 0)
                . (($new['replace'] ?? true) ? ' — الوضع: استبدال اليوم' : ' — الوضع: إضافة بدون استبدال');
        }

        if ($record->action === AttendanceAudit::ACTION_SYNCED) {
            return 'جهاز: ' . ($new['device'] ?? '—')
                . ' — بصمات: ' . (int) ($new['logs'] ?? 0)
                . ' — أيام: ' . (int) ($new['days'] ?? 0);
        }

        if (in_array($record->action, [AttendanceAudit::ACTION_APPROVED, AttendanceAudit::ACTION_REJECTED], true)) {
            return 'بصمة الساعة: ' . ($new['punch_time'] ?? '—')
                . (isset($new['reason']) && $new['reason'] !== '' ? ' — السبب: ' . $new['reason'] : '');
        }

        $labels = self::fieldLabels();
        $parts = [];

        foreach ($new as $field => $value) {
            if (! isset($labels[$field])) {
                continue;
            }

            $from = $old[$field] ?? null;
            $parts[] = $labels[$field] . ': ' . ($from === null || $from === '' ? '—' : $from)
                . ' ← ' . ($value === null || $value === '' ? '—' : $value);
        }

        if ($record->action === AttendanceAudit::ACTION_DELETED && $parts === []) {
            return 'حذف صف الحضور #' . ($record->auditable_id ?? '—');
        }

        return $parts === [] ? '—' : implode(' | ', $parts);
    }

    /** @return array<string, string> */
    public static function fieldLabels(): array
    {
        return [
            'employee_id' => 'الموظف',
            'shift_id' => 'الوردية',
            'work_date' => 'التاريخ',
            'check_in_time' => 'الحضور',
            'check_out_time' => 'الانصراف',
            'total_hours' => 'الساعات',
            'late_minutes' => 'التأخير (دقيقة)',
            'overtime_minutes' => 'الإضافي (دقيقة)',
            'early_leave_minutes' => 'انصراف مبكر (دقيقة)',
            'is_overnight' => 'وردية ليلية',
            'status' => 'الحالة',
            'source' => 'المصدر',
            'attendance_type' => 'نوع الحضور',
            'notes' => 'ملاحظات',
        ];
    }

    /**
     * السجل مقصور على شركات المستخدم النشطة، والسوبر أدمن بيشوف الكل.
     */
    protected static function scopedQuery(): Builder
    {
        $query = AttendanceAudit::query()->with(['actor', 'employee']);

        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return $query;
        }

        $companyIds = method_exists($user, 'activeCompanyIds')
            ? array_values(array_map('intval', (array) $user->activeCompanyIds()))
            : [];

        return $query->whereIn('attendance_audit.company_id', $companyIds === [] ? [0] : $companyIds);
    }
}
