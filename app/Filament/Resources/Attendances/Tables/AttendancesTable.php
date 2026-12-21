<?php

namespace App\Filament\Resources\Attendances\Tables;

use App\Models\PayrollSetting;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use App\Models\AttendanceAudit;
use App\Services\AttendanceAuditService;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class AttendancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->columns([
                TextColumn::make('work_date')
                    ->label('اليوم')
                    ->date('Y-m-d')
                    ->sortable(),

                TextColumn::make('employee.biometric_code')
                    ->label('كود البصمة')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('employee.name')
                    ->label('الموظف')
                    ->searchable(),

                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('shift.name')
                    ->label('الوردية'),

                TextColumn::make('check_in_time')
                    ->label('الدخول')
                    ->time('H:i')
                    ->placeholder('-'),

                TextColumn::make('check_out_time')
                    ->label('الخروج')
                    ->time('H:i')
                    ->placeholder('-'),

                TextColumn::make('total_hours')
                    ->label('الساعات')
                    ->formatStateUsing(fn ($state): string => self::formatDecimalHoursAsTime($state))
                    ->placeholder('-'),

                TextColumn::make('late_minutes')
                    ->label('التأخير')
                    ->formatStateUsing(fn ($state): string => self::formatMinutesAsTimeOrDash($state))
                    ->placeholder('-'),

                TextColumn::make('early_leave_minutes')
                    ->label('الخروج المبكر')
                    ->formatStateUsing(fn ($state): string => self::formatMinutesAsTimeOrDash($state))
                    ->placeholder('-'),

                TextColumn::make('overtime_minutes')
                    ->label('دقائق إضافية')
                    ->formatStateUsing(fn ($state): string => self::formatMinutesAsTimeOrDash($state))
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->html()
                    ->weight(FontWeight::SemiBold)
                    ->formatStateUsing(function (string $state, $record): HtmlString {
                        $badges = self::statusBadgesForRecord($record, $state);
                        $html = collect($badges)
                            ->map(function (array $badge): string {
                                return '<span style="display:inline-block;margin-inline-end:6px;margin-bottom:4px;padding:2px 10px;border-radius:9999px;font-size:12px;background:' . $badge['bg'] . ';color:' . $badge['fg'] . ';">' . e($badge['label']) . '</span>';
                            })
                            ->implode('');

                        return new HtmlString($html ?: '<span style="display:inline-block;padding:2px 10px;border-radius:9999px;font-size:12px;background:#f3f4f6;color:#374151;">' . e(self::statusLabel($state)) . '</span>');
                    }),

                TextColumn::make('overtimeApprover.name')
                    ->label('اعتمده')
                    ->placeholder('----')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('work_date')
                    ->label('التاريخ')
                    ->form([
                        DatePicker::make('from')->label('من'),
                        DatePicker::make('until')->label('إلى'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($query, $date) => $query->where('work_date', '>=', $date))
                        ->when($data['until'] ?? null, fn ($query, $date) => $query->where('work_date', '<=', $date))),

                SelectFilter::make('company_id')
                    ->label('الشركة')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'present' => 'حاضر',
                        'late' => 'متأخر',
                        'late_early_leave' => 'متأخر + خروج مبكر',
                        'absent' => 'غائب',
                        'missing_check_in' => 'لا توجد بصمة دخول',
                        'missing_check_out' => 'لا توجد بصمة خروج',
                        'early_leave' => 'خروج مبكر',
                        'holiday' => 'إجازة',
                        'leave' => 'إجازة معتمدة',
                        'rejected_leave' => 'إجازة مرفوضة',
                        'overtime' => 'ساعات إضافية',
                        'off_day' => 'راحة وردية',
                    ]),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\Attendances\AttendanceResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('approveOvertime')
                    ->label('اعتماد الإضافي')
                    ->icon('heroicon-m-check-badge')
                    ->extraAttributes(['class' => 'rb-green'])
                    ->visible(function ($record): bool {
                        if (! self::canManageAttendance()) {
                            return false;
                        }

                        static $graceByCompany = [];

                        if ($record->overtime_approved_at) {
                            return false;
                        }

                        if (! array_key_exists($record->company_id, $graceByCompany)) {
                            $graceByCompany[$record->company_id] = (int) PayrollSetting::forCompany($record->company_id)->ot_grace_after_shift;
                        }

                        $graceMinutes = $graceByCompany[$record->company_id];

                        return (int) $record->overtime_minutes >= max(0, $graceMinutes);
                    })
                    ->action(function ($record): void {
                        if (! self::canManageAttendance()) {
                            Notification::make()->title('لا تملك صلاحية إدارة الحضور.')->danger()->send();

                            return;
                        }

                        $record->update([
                            'overtime_approved_by' => auth()->id(),
                            'overtime_approved_at' => now(),
                            'status' => 'overtime',
                        ]);
                    }),
                Action::make('unapproveOvertime')
                    ->label('إلغاء الاعتماد')
                    ->icon('heroicon-m-x-circle')
                    ->extraAttributes(['class' => 'rb-ghost'])
                    ->visible(fn ($record): bool => self::canManageAttendance() && $record->status === 'overtime' && $record->overtime_approved_at)
                    ->action(function ($record): void {
                        if (! self::canManageAttendance()) {
                            Notification::make()->title('لا تملك صلاحية إدارة الحضور.')->danger()->send();

                            return;
                        }

                        $fallbackStatus = $record->check_in_time && $record->check_out_time
                            ? ((int) $record->late_minutes > 0
                                ? ((int) $record->early_leave_minutes > 0 ? 'late_early_leave' : 'late')
                                : ((int) $record->early_leave_minutes > 0 ? 'early_leave' : ((string) $record->notes === 'يوم عطلة' ? 'off_day' : 'present')))
                            : ($record->check_in_time ? 'missing_check_out' : 'missing_check_in');

                        $record->update([
                            'overtime_approved_by' => null,
                            'overtime_approved_at' => null,
                            'status' => $fallbackStatus,
                        ]);
                    }),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(function ($records): void {
                            $service = app(AttendanceAuditService::class);

                            foreach ($records as $record) {
                                $service->record(
                                    AttendanceAudit::ACTION_DELETED,
                                    $record,
                                    $service->snapshot($record),
                                    [],
                                );
                            }
                        }),
                ]),
            ]);
    }

    public static function statusLabel(string $state): string
    {
        return match ($state) {
            'present' => 'حاضر',
            'late' => 'متأخر',
            'late_early_leave' => 'متأخر + خروج مبكر',
            'early_leave' => 'خروج مبكر',
            'absent' => 'غائب',
            'missing_check_in' => 'لا توجد بصمة دخول',
            'missing_check_out' => 'لا توجد بصمة خروج',
            'holiday' => 'إجازة',
            'leave' => 'إجازة معتمدة',
            'rejected_leave' => 'إجازة مرفوضة',
            'overtime' => 'ساعات إضافية',
            'off_day' => 'راحة وردية',
            default => $state,
        };
    }

    /**
     * @return array<int, array{label:string,bg:string,fg:string}>
     */
    public static function statusBadgesForRecord($record, ?string $state = null): array
    {
        $state ??= (string) ($record->status ?? '');
        $badges = [];

        $hasLate = (int) ($record->late_minutes ?? 0) > 0;
        $hasEarlyLeave = (int) ($record->early_leave_minutes ?? 0) > 0;

        if ($hasLate && $hasEarlyLeave) {
            return [
                ['label' => 'متأخر', 'bg' => '#fef3c7', 'fg' => '#92400e'],
                ['label' => 'خروج مبكر', 'bg' => '#ffedd5', 'fg' => '#9a3412'],
            ];
        }

        if ($hasLate) {
            $badges[] = ['label' => 'متأخر', 'bg' => '#fef3c7', 'fg' => '#92400e'];
        }

        if ($hasEarlyLeave) {
            $badges[] = ['label' => 'خروج مبكر', 'bg' => '#ffedd5', 'fg' => '#9a3412'];
        }

        if ($state === 'missing_check_in') {
            $badges[] = ['label' => 'لا توجد بصمة دخول', 'bg' => '#fef2f2', 'fg' => '#b91c1c'];
        }

        if ($state === 'missing_check_out') {
            $badges[] = ['label' => 'لا توجد بصمة خروج', 'bg' => '#fff7ed', 'fg' => '#c2410c'];
        }

        if ($badges === []) {
            $badges[] = match ($state) {
                'present' => ['label' => 'حاضر', 'bg' => '#dcfce7', 'fg' => '#166534'],
                'absent' => ['label' => 'غائب', 'bg' => '#fee2e2', 'fg' => '#991b1b'],
                'holiday' => ['label' => 'إجازة', 'bg' => '#dbeafe', 'fg' => '#1e3a8a'],
                'leave' => ['label' => 'إجازة معتمدة', 'bg' => '#e0f2fe', 'fg' => '#0c4a6e'],
                'rejected_leave' => ['label' => 'إجازة مرفوضة', 'bg' => '#ffe4e6', 'fg' => '#9f1239'],
                'off_day' => ['label' => 'راحة وردية', 'bg' => '#f3f4f6', 'fg' => '#374151'],
                default => ['label' => self::statusLabel($state), 'bg' => '#f3f4f6', 'fg' => '#374151'],
            };
        }

        $note = trim((string) ($record->notes ?? ''));
        if ($note === 'مختلفة' || str_starts_with($note, 'وردية مختلفة')) {
            $badges[] = ['label' => 'وردية مختلفة', 'bg' => '#ffedd5', 'fg' => '#c2410c'];
        }

        return $badges;
    }

    private static function formatNote(?string $state): ?string
    {
        $state = trim((string) $state);

        if ($state === '') {
            return null;
        }

        // "غائب لعدم وجود بصمة" and "تم إنشاؤه تلقائيًا لعدم وجود بصمة" both read as a plain absence.
        if (str_contains($state, 'لعدم وجود بصمة')) {
            return 'غائب';
        }

        return $state;
    }

    private static function formatDecimalHoursAsTime($state): string
    {
        if ($state === null || $state === '') {
            return '-';
        }

        $minutes = (int) round(((float) $state) * 60);

        return self::formatMinutesAsTime($minutes);
    }

    private static function formatMinutesAsTimeOrDash($state): string
    {
        $minutes = max(0, (int) round((float) ($state ?? 0)));

        return $minutes === 0 ? '-' : self::formatMinutesAsTime($minutes);
    }

    private static function formatMinutesAsTime($state): string
    {
        $minutes = max(0, (int) round((float) ($state ?? 0)));

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** اعتماد الوقت الإضافي وإلغاء اعتماده مقصور على من يملك attendance.manage. */
    private static function canManageAttendance(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('attendance.manage');
    }
}
