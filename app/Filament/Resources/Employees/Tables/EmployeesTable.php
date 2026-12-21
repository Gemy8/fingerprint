<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Concerns\LocationAssignmentFields;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\EmployeeAccountService;
use App\Services\LocationAssignmentService;
use App\Support\EmployeeShiftSummary;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('employee_code')
                    ->label('الكود')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('اسم الموظف')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('company.name')
                    ->label('الشركة')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('department.name')
                    ->label('القسم')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('locations_count')
                    ->label('مواقع البصمة')
                    ->badge()
                    ->state(fn (Employee $record): string => $record->location_restricted
                        ? LocationAssignmentService::locationCountLabel((int) ($record->locations_count ?? 0))
                        : 'كل المواقع')
                    ->color(fn (string $state): string => match ($state) {
                        'كل المواقع' => 'success',
                        'غير محدد' => 'danger',
                        default => 'info',
                    }),

                TextColumn::make('today_shift')
                    ->label('وردية اليوم')
                    ->state(fn ($record): string => EmployeeShiftSummary::shiftNameForDate($record))
                    ->badge()
                    ->color(fn (string $state): string => in_array($state, [EmployeeShiftSummary::OFF_DAY, EmployeeShiftSummary::NONE], true) ? 'gray' : 'success'),

                TextColumn::make('shifts_display')
                    ->label('الورديات')
                    ->state(fn ($record): string => EmployeeShiftSummary::line($record))
                    ->limit(50)
                    ->tooltip(fn ($record): string => collect(EmployeeShiftSummary::lines($record))->implode(' | ')),

                TextColumn::make('overtime_hour_rate')
                    ->label('ساعة الإضافية')
                    ->money('EGP')
                    ->toggleable(),

                TextColumn::make('insurance_deduction')
                    ->label('التأمينات الاجتماعية')
                    ->money('EGP')
                    ->toggleable(),

                TextColumn::make('monthly_bonus')
                    ->label('مكافأة شهرية')
                    ->money('EGP')
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('status')
                    ->label('نشط')
                    ->boolean(),

                TextColumn::make('account.username')
                    ->label('اسم الدخول')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('portal_device')
                    ->label('جهاز الموبايل')
                    ->badge()
                    ->state(fn (Employee $record): string => $record->account?->deviceStateLabel() ?? 'بدون حساب')
                    ->color(fn (string $state): string => match ($state) {
                        'جهاز معتمد' => 'success',
                        'جهاز بانتظار الاعتماد' => 'warning',
                        'لم يُربط بجهاز' => 'info',
                        default => 'gray',
                    })
                    ->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('status')
                    ->label('الحالة')
                    ->placeholder('الكل')
                    ->trueLabel('نشط')
                    ->falseLabel('غير نشط'),

                SelectFilter::make('company_id')
                    ->label('الشركة')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('department_id')
                    ->label('القسم')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('shift')
                    ->label('الوردية')
                    ->multiple()
                    ->options(fn (): array => Shift::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $ids = array_filter((array) ($data['values'] ?? []), fn ($id) => filled($id));
                        if (isset($data['value']) && filled($data['value'])) {
                            $ids[] = $data['value'];
                        }

                        if ($ids === []) {
                            return $query;
                        }

                        return $query->where(fn (Builder $q) => $q
                            ->whereIn('employees.shift_id', $ids)
                            ->orWhereHas('shifts', fn (Builder $s) => $s->whereIn('shifts.id', $ids))
                            ->orWhereHas('shiftSchedules', fn (Builder $s) => $s->whereIn('shift_id', $ids)));
                    }),
            ])
            ->recordUrl(fn ($record): string => EmployeeResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('allowedLocations')
                    ->label('مواقع البصمة')
                    ->icon('heroicon-m-map-pin')
                    ->color('gray')
                    ->visible(fn (): bool => EmployeeResource::canCreate())
                    ->modalHeading(fn (Employee $record): string => 'مواقع البصمة — ' . $record->name)
                    ->modalSubmitActionLabel('حفظ')
                    ->modalCancelActionLabel('إلغاء')
                    ->modalWidth('2xl')
                    ->fillForm(fn (Employee $record): array => [
                        'location_ids' => app(LocationAssignmentService::class)->assignedLocationIds($record),
                    ])
                    ->schema(fn (Employee $record): array => [
                        LocationAssignmentFields::locationSection((int) $record->company_id),
                    ])
                    ->action(function (Employee $record, array $data): void {
                        app(LocationAssignmentService::class)->syncEmployeeLocations(
                            $record,
                            array_map('intval', (array) ($data['location_ids'] ?? [])),
                        );

                        $total = count(app(LocationAssignmentService::class)->assignedLocationIds($record));

                        Notification::make()
                            ->title('تم حفظ مواقع البصمة')
                            ->body($total > 0
                                ? 'الموظف مقيد على ' . LocationAssignmentService::locationCountLabel($total) . '.'
                                : 'الموظف غير مقيد، يسجل من كل مواقع الشركة النشطة.')
                            ->success()
                            ->send();
                    }),

                Action::make('approveDevice')
                    ->label('اعتماد الجهاز')
                    ->icon('heroicon-m-device-phone-mobile')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('اعتماد جهاز جديد')
                    ->modalDescription('سيتم ربط حساب الموظف بالجهاز الذي حاول الدخول منه.')
                    ->visible(fn (Employee $record): bool => EmployeeResource::canCreate() && (bool) $record->account?->hasPendingDevice())
                    ->action(function (Employee $record): void {
                        $account = $record->account;

                        if (! $account) {
                            return;
                        }

                        $approved = app(EmployeeAccountService::class)->approveDevice($account);

                        Notification::make()
                            ->title($approved ? 'تم اعتماد الجهاز' : 'لا يوجد جهاز بانتظار الاعتماد')
                            ->success()
                            ->send();
                    }),

                Action::make('resetPassword')
                    ->label('كلمة المرور')
                    ->icon('heroicon-m-key')
                    ->color('gray')
                    ->visible(fn (): bool => EmployeeResource::canCreate())
                    ->requiresConfirmation()
                    ->modalHeading('إنشاء كلمة مرور جديدة')
                    ->modalDescription('كلمة المرور الجديدة تظهر مرة واحدة فقط.')
                    ->action(function (Employee $record): void {
                        $service = app(EmployeeAccountService::class);
                        $result = $service->ensureFor($record);
                        $password = $result['password'] ?? $service->resetPassword($result['account']);

                        Notification::make()
                            ->title('بيانات الدخول')
                            ->body('اسم الدخول: ' . $result['account']->username . ' — كلمة المرور: ' . $password)
                            ->persistent()
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}


