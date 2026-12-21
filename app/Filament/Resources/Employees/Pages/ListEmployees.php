<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Exports\EmployeeImportTemplateExport;
use App\Filament\Concerns\ResolvesCompanyField;
use App\Filament\Pages\BulkShiftAssignment;
use App\Filament\Pages\EmployeeAccounts;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\EmployeesStyle;
use App\Imports\EmployeesImport;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListEmployees extends ListRecords
{
    use ResolvesCompanyField;

    protected static string $resource = EmployeeResource::class;

    public function boot(): void
    {
        EmployeesStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulkShiftAssignment')
                ->label('تعيين ورديات جماعي')
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->extraAttributes(['class' => 'rb-soft'])
                ->url(BulkShiftAssignment::getUrl()),
            Action::make('employeeAccounts')
                ->label('حسابات الموظفين')
                ->icon('heroicon-o-identification')
                ->color('gray')
                ->extraAttributes(['class' => 'rb-soft'])
                ->visible(fn (): bool => EmployeeResource::canCreate())
                ->url(EmployeeAccounts::getUrl()),
            Action::make('downloadTemplate')
                ->label('تحميل قالب Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->extraAttributes(['class' => 'rb-soft'])
                ->url(route('employees.import-template'))
                ->openUrlInNewTab(),
            Action::make('importExcel')
                ->label('استيراد Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->extraAttributes(['class' => 'rb-soft'])
                ->visible(fn (): bool => EmployeeResource::canCreate())
                ->modalHeading('استيراد الموظفين من Excel')
                ->modalSubmitActionLabel('استيراد')
                ->form([
                    Select::make('company_id')
                        ->label('الشركة')
                        ->options(fn (): array => self::companyOptions())
                        ->default(fn (): ?int => self::defaultCompanyId())
                        ->searchable()
                        ->disabled(fn (): bool => self::shouldLockCompanyField())
                        ->dehydrated()
                        ->required(),

                    FileUpload::make('file')
                        ->label('ملف Excel')
                        ->disk('local')
                        ->directory('employee-imports')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $company = Company::query()->findOrFail((int) $data['company_id']);
                    $path = Storage::disk('local')->path($data['file']);

                    Excel::import(new EmployeesImport($company), $path);

                    Notification::make()
                        ->title('تم استيراد الموظفين بنجاح')
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->extraAttributes(['class' => 'rb-primary']),
        ];
    }
}

