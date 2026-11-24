<?php

namespace App\Filament\Resources\Attendances\Schemas;

use App\Filament\Concerns\ResolvesCompanyField;
use App\Models\Employee;
use App\Models\PayrollSetting;
use App\Models\Shift;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AttendanceForm
{
    use ResolvesCompanyField;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الحضور')
                    ->schema([
                        Select::make('company_id')
                            ->label('الشركة')
                            ->options(fn (): array => self::companyOptions())
                            ->default(fn (): ?int => self::defaultCompanyId())
                            ->searchable()
                            ->disabled(fn (): bool => self::shouldLockCompanyField())
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set))
                            ->dehydrated()
                            ->required(),

                        Select::make('employee_id')
                            ->label('الموظف')
                            ->relationship('employee', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set))
                            ->required(),

                        Select::make('shift_id')
                            ->label('الوردية')
                            ->relationship('shift', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set)),

                        Select::make('device_id')
                            ->label('الجهاز')
                            ->relationship('device', 'device_type')
                            ->searchable()
                            ->preload(),

                        DatePicker::make('work_date')
                            ->label('اليوم')
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set))
                            ->required(),

                        DateTimePicker::make('check_in_time')
                            ->label('وقت الدخول')
                            ->seconds(false)
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set)),

                        DateTimePicker::make('check_out_time')
                            ->label('وقت الخروج')
                            ->seconds(false)
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set, callable $get) => self::syncRealtimeAttendance($get, $set)),

                        TextInput::make('total_hours')
                            ->label('إجمالي الساعات')
                            ->numeric()
                            ->readOnly(),

                        TextInput::make('late_minutes')
                            ->label('دقائق التأخير')
                            ->numeric()
                            ->default(0)
                            ->readOnly(),

                        TextInput::make('overtime_minutes')
                            ->label('دقائق الإضافي')
                            ->numeric()
                            ->default(0)
                            ->readOnly(),

                        TextInput::make('early_leave_minutes')
                            ->label('الخروج المبكر بالدقائق')
                            ->numeric()
                            ->default(0)
                            ->readOnly(),

                        Toggle::make('is_overnight')
                            ->label('وردية ليلية'),

                        Select::make('status')
                            ->label('الحالة')
                            ->options([
                                'present' => 'حاضر',
                                'absent' => 'غائب',
                                'late' => 'متأخر',
                                'late_early_leave' => 'متأخر + خروج مبكر',
                                'missing_check_in' => 'لا توجد بصمة دخول',
                                'missing_check_out' => 'لا توجد بصمة خروج',
                                'early_leave' => 'خروج مبكر',
                                'holiday' => 'إجازة',
                                'off_day' => 'راحة وردية',
                                'overtime' => 'إضافي',
                            ])
                            ->default('present')
                            ->required(),

                        Select::make('source')
                            ->label('المصدر')
                            ->options([
                                'device' => 'جهاز',
                                'manual' => 'يدوي',
                                'api' => 'API',
                            ])
                            ->default('manual'),

                        Select::make('attendance_type')
                            ->label('نوع الحضور')
                            ->options([
                                'normal' => 'عادي',
                                'mission' => 'مأمورية',
                                'remote' => 'عن بعد',
                                'field' => 'ميداني',
                            ])
                            ->default('normal'),

                        Textarea::make('notes')
                            ->label('ملاحظات')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    private static function syncRealtimeAttendance(callable $get, callable $set): void
    {
        foreach (self::calculateRealtimeSnapshot($get) as $key => $value) {
            $set($key, $value);
        }
    }

    private static function calculateRealtimeSnapshot(callable $get): array
    {
        $currentStatus = (string) ($get('status') ?? '');
        $checkIn = self::parseDateTime($get('check_in_time'), $get('work_date'));
        $checkOut = self::parseDateTime($get('check_out_time'), $get('work_date'));
        $shift = self::resolveShift($get);
        $settings = self::resolvePayrollSettings($get);

        if ($checkIn && $checkOut && $shift && $shift->end_time && $shift->start_time && $checkOut->lessThan($checkIn)) {
            $shiftEnd = self::shiftEndAt($shift, $get('work_date'));

            if ($shiftEnd && $checkOut->lessThan($shiftEnd) && $shiftEnd->greaterThan($checkIn)) {
                $checkOut = $checkOut->copy()->addDay();
            }
        }

        $shiftStart = $shift ? self::shiftStartAt($shift, $get('work_date')) : null;
        $shiftEnd = $shift ? self::shiftEndAt($shift, $get('work_date')) : null;

        $lateMinutes = 0;
        $earlyLeaveMinutes = 0;
        $overtimeMinutes = 0;
        $totalHours = null;

        if ($checkIn && $checkOut && $checkOut->greaterThanOrEqualTo($checkIn)) {
            $totalHours = round($checkIn->diffInMinutes($checkOut) / 60, 2);
        }

        if ($checkIn && $shiftStart && $checkIn->greaterThan($shiftStart)) {
            $lateDiff = $shiftStart->diffInMinutes($checkIn);
            $graceMinutes = max(0, (int) ($shift->late_after ?? 0));

            $lateMinutes = $lateDiff > $graceMinutes ? $lateDiff : 0;
        }

        if ($checkOut && $shiftEnd) {
            if ($checkOut->greaterThan($shiftEnd)) {
                $overtimeMinutes = $shiftEnd->diffInMinutes($checkOut);
            } elseif ($checkOut->lessThan($shiftEnd) && $settings->early_leave_enabled) {
                $earlyLeaveDiff = $checkOut->diffInMinutes($shiftEnd);
                $earlyLeaveMinutes = $earlyLeaveDiff > max(0, (int) $settings->early_leave_grace_minutes) ? $earlyLeaveDiff : 0;
            }
        }

        return [
            'total_hours' => $totalHours,
            'late_minutes' => $lateMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'status' => self::resolveStatus($currentStatus, $checkIn, $checkOut, $lateMinutes, $earlyLeaveMinutes),
            'is_overnight' => (bool) ($shift && $shift->end_time && $shift->start_time && $shift->end_time < $shift->start_time),
        ];
    }

    private static function resolvePayrollSettings(callable $get): PayrollSetting
    {
        $companyId = (int) ($get('company_id') ?? 0);

        if ($companyId > 0) {
            return PayrollSetting::forCompany($companyId);
        }

        $settings = new PayrollSetting();
        $settings->forceFill(PayrollSetting::defaults());

        return $settings;
    }

    private static function resolveShift(callable $get): ?Shift
    {
        $shiftId = $get('shift_id');

        if (filled($shiftId)) {
            return Shift::query()->find($shiftId);
        }

        $employeeId = $get('employee_id');

        if (filled($employeeId)) {
            return Employee::query()->with('shift')->find($employeeId)?->shift;
        }

        return null;
    }

    private static function resolveStatus(string $currentStatus, ?Carbon $checkIn, ?Carbon $checkOut, int $lateMinutes, int $earlyLeaveMinutes): string
    {
        if (! $checkIn && ! $checkOut) {
            return in_array($currentStatus, ['holiday', 'off_day', 'leave', 'rejected_leave'], true)
                ? $currentStatus
                : 'absent';
        }

        if (! $checkIn) {
            return 'missing_check_in';
        }

        if (! $checkOut) {
            return 'missing_check_out';
        }

        if ($lateMinutes > 0 && $earlyLeaveMinutes > 0) {
            return 'late_early_leave';
        }

        if ($lateMinutes > 0) {
            return 'late';
        }

        if ($earlyLeaveMinutes > 0) {
            return 'early_leave';
        }

        return 'present';
    }

    private static function parseDateTime(mixed $value, mixed $workDate = null): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy();
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            if (filled($workDate) && is_string($value) && preg_match('/^\d{2}:\d{2}$/', $value)) {
                try {
                    return Carbon::parse($workDate . ' ' . $value . ':00');
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }
    }

    private static function shiftStartAt(Shift $shift, mixed $workDate = null): ?Carbon
    {
        if (blank($shift->start_time)) {
            return null;
        }

        $base = Carbon::parse($workDate ?: now()->toDateString())->startOfDay();

        return $base->copy()->setTimeFromTimeString($shift->start_time);
    }

    private static function shiftEndAt(Shift $shift, mixed $workDate = null): ?Carbon
    {
        if (blank($shift->end_time)) {
            return null;
        }

        $base = Carbon::parse($workDate ?: now()->toDateString())->startOfDay();
        $endAt = $base->copy()->setTimeFromTimeString($shift->end_time);
        $startAt = blank($shift->start_time) ? null : $base->copy()->setTimeFromTimeString($shift->start_time);

        if ($startAt && $endAt->lessThanOrEqualTo($startAt)) {
            $endAt->addDay();
        }

        return $endAt;
    }
}
