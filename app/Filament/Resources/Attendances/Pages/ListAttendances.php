<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Concerns\ResolvesCompanyField;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\OfficialHolidays\OfficialHolidayResource;
use App\Services\AttendanceCalendarService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAttendances extends ListRecords
{
    use ResolvesCompanyField;

    protected static string $resource = AttendanceResource::class;

    public function getExtraBodyAttributes(): array
    {
        return [
            'class' => 'attendance-list-page',
        ];
    }

    public function mount(): void
    {
        parent::mount();

        app(AttendanceCalendarService::class)->syncCurrentMonth();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncMonth')
                ->label('تحديث أيام الشهر')
                ->icon('heroicon-m-arrow-path')
                ->action(function (): void {
                    $created = app(AttendanceCalendarService::class)->syncCurrentMonth();

                    Notification::make()
                        ->title('تم تحديث أيام الشهر')
                        ->body('تم إنشاء ' . $created . ' سجل حضور/راحة/غياب جديد.')
                        ->success()
                        ->send();
                }),
            Action::make('createOfficialHoliday')
                ->label('إضافة إجازة رسمية')
                ->icon('heroicon-m-calendar-days')
                ->color('warning')
                ->visible(fn (): bool => $this->canManageOfficialHolidays())
                ->url(fn (): string => OfficialHolidayResource::getUrl('create', [
                    'company_id' => $this->selectedCompanyId() ?? self::defaultCompanyId(),
                    'holiday_date' => now()->toDateString(),
                ])),
            CreateAction::make(),
        ];
    }

    private function canManageOfficialHolidays(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->hasRole('super_admin') || $user?->can('official_holidays.manage'));
    }

    private function selectedCompanyId(): ?int
    {
        $companyId = request()->integer('tableFilters.company_id.value');

        return $companyId > 0 ? $companyId : null;
    }
}
