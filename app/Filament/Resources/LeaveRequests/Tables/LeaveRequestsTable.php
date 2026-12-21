<?php

namespace App\Filament\Resources\LeaveRequests\Tables;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use Carbon\CarbonPeriod;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('employee.employee_code')->label('الكود')->searchable(),
                TextColumn::make('employee.name')->label('الموظف')->searchable(),
                TextColumn::make('company.name')->label('الشركة')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('leave_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::typeLabel($state)),
                TextColumn::make('start_date')->label('من')->date('Y-m-d'),
                TextColumn::make('end_date')->label('إلى')->date('Y-m-d'),
                TextColumn::make('days_count')->label('أيام')->numeric(decimalPlaces: 2),
                TextColumn::make('minutes_count')->label('دقائق'),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => self::statusLabel($state)),
                TextColumn::make('approver.name')->label('اعتمد بواسطة')->placeholder('-'),
                TextColumn::make('approved_at')->label('تاريخ الاعتماد')->dateTime('Y-m-d H:i')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('leave_type')
                    ->label('نوع الإجازة')
                    ->options([
                        'annual' => 'سنوية',
                        'casual' => 'عارضة',
                        'sick' => 'مرضي',
                        'bereavement' => 'منحة وفاة',
                        'marriage' => 'منحة زواج',
                        'mission' => 'مأمورية',
                        'permission' => 'إذن',
                    ]),
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'pending' => 'قيد المراجعة',
                        'approved' => 'معتمدة',
                        'rejected' => 'مرفوضة',
                        'cancelled' => 'ملغية',
                    ]),
            ])
            ->recordUrl(fn ($record): string => \App\Filament\Resources\LeaveRequests\LeaveRequestResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('approve')
                    ->extraAttributes(['class' => 'rb-primary'])
                    ->label('اعتماد')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->visible(fn ($record): bool => self::canApprove() && $record->status === 'pending')
                    ->action(function ($record): void {
                        if (! self::canApprove()) {
                            Notification::make()->title('لا تملك صلاحية اعتماد الإجازات.')->danger()->send();

                            return;
                        }

                        if (! self::hasEnoughBalance($record)) {
                            Notification::make()
                                ->title(self::insufficientBalanceMessage($record))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        self::syncAttendanceStatus($record, 'leave', 'إجازة معتمدة');
                    }),
                Action::make('reject')
                    ->extraAttributes(['class' => 'rb-danger'])
                    ->label('رفض')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->visible(fn ($record): bool => self::canApprove() && $record->status === 'pending')
                    ->form([
                        Textarea::make('review_note')->label('سبب الرفض')->required(),
                    ])
                    ->action(function ($record, array $data): void {
                        if (! self::canApprove()) {
                            Notification::make()->title('لا تملك صلاحية اعتماد الإجازات.')->danger()->send();

                            return;
                        }

                        $record->update([
                            'status' => 'rejected',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                            'review_note' => $data['review_note'] ?? null,
                        ]);

                        self::syncAttendanceStatus($record, 'rejected_leave', 'إجازة مرفوضة');
                    }),
                Action::make('returnPending')
                    ->extraAttributes(['class' => 'rb-cancel'])
                    ->label('إرجاع للمراجعة')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn ($record): bool => self::canApprove() && in_array($record->status, ['approved', 'rejected', 'cancelled'], true))
                    ->action(function ($record): void {
                        if (! self::canApprove()) {
                            Notification::make()->title('لا تملك صلاحية اعتماد الإجازات.')->danger()->send();

                            return;
                        }

                        $record->update([
                            'status' => 'pending',
                            'approved_by' => null,
                            'approved_at' => null,
                        ]);

                        self::syncAttendanceStatus($record, 'absent', null);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function typeLabel(string $state): string
    {
        return match ($state) {
            'annual' => 'السنوية',
            'casual' => 'العارضة',
            'sick' => 'المرضية',
            'bereavement' => 'منحة وفاة',
            'marriage' => 'منحة زواج',
            'mission' => 'مأمورية',
            'permission' => 'إذن',
            default => $state,
        };
    }

    private static function statusLabel(string $state): string
    {
        return match ($state) {
            'approved' => 'معتمدة',
            'rejected' => 'مرفوضة',
            'cancelled' => 'ملغية',
            default => 'قيد المراجعة',
        };
    }

    private static function hasEnoughBalance($record): bool
    {
        if (! in_array($record->leave_type, ['annual', 'casual', 'sick'], true)) {
            return true;
        }

        $employee = $record->employee;
        if (! $employee) {
            return false;
        }

        $yearStart = $record->start_date->copy()->startOfYear();
        $yearEnd = $record->start_date->copy()->endOfYear();

        $used = (float) LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('leave_type', $record->leave_type)
            ->whereDate('start_date', '>=', $yearStart->toDateString())
            ->whereDate('end_date', '<=', $yearEnd->toDateString())
            ->where('id', '!=', $record->id)
            ->sum('days_count');

        $available = match ($record->leave_type) {
            'annual' => (float) $employee->annual_leave_days,
            'casual' => (float) $employee->casual_leave_days,
            'sick' => (float) $employee->sick_leave_days,
            default => 0,
        };

        return ($used + (float) $record->days_count) <= $available;
    }

    private static function insufficientBalanceMessage($record): string
    {
        $employee = $record->employee;

        if (! $employee || ! in_array($record->leave_type, ['annual', 'casual', 'sick'], true)) {
            return 'رصيد الإجازة غير كافٍ لهذا الطلب';
        }

        $yearStart = $record->start_date->copy()->startOfYear();
        $yearEnd = $record->start_date->copy()->endOfYear();

        $used = (float) LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('leave_type', $record->leave_type)
            ->whereDate('start_date', '>=', $yearStart->toDateString())
            ->whereDate('end_date', '<=', $yearEnd->toDateString())
            ->where('id', '!=', $record->id)
            ->sum('days_count');

        $available = match ($record->leave_type) {
            'annual' => (float) $employee->annual_leave_days,
            'casual' => (float) $employee->casual_leave_days,
            'sick' => (float) $employee->sick_leave_days,
            default => 0,
        };

        $remaining = max(0, round($available - $used, 2));
        $leaveTypeLabel = self::typeLabel($record->leave_type);

        if ($remaining <= 0) {
            return 'لقد نفد رصيد الإجازة ' . $leaveTypeLabel;
        }

        return 'المتبقي من رصيد الإجازة ' . $leaveTypeLabel . ' هو ' . rtrim(rtrim(number_format($remaining, 2, '.', ''), '0'), '.') . ' يوم فقط';
    }

    private static function syncAttendanceStatus($record, string $status, ?string $note): void
    {
        if ($record->leave_type === 'permission') {
            return;
        }

        foreach (CarbonPeriod::create($record->start_date, $record->end_date) as $date) {
            $attendance = Attendance::query()
                ->where('employee_id', $record->employee_id)
                ->whereDate('work_date', $date->toDateString())
                ->first();

            if ($attendance) {
                $attendance->update([
                    'status' => $status,
                    'notes' => $note,
                ]);

                continue;
            }

            Attendance::create([
                'employee_id' => $record->employee_id,
                'company_id' => $record->company_id,
                'shift_id' => $record->employee?->shift_id,
                'work_date' => $date->toDateString(),
                'status' => $status,
                'source' => 'manual',
                'attendance_type' => 'normal',
                'notes' => $note,
            ]);
        }
    }

    /** اعتماد ورفض وإرجاع الإجازة مقصور على من يملك leave.approve. */
    private static function canApprove(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        return $user->can('leave.approve');
    }
}
