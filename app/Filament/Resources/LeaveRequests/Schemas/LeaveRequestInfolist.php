<?php

namespace App\Filament\Resources\LeaveRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaveRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الطلب')
                ->columns(2)
                ->schema([
                TextEntry::make('company.name')->label('الشركة'),
                TextEntry::make('employee.name')->label('الموظف'),
                TextEntry::make('leave_type')
                    ->label('النوع')
                    ->formatStateUsing(fn (string $state): string => self::typeLabel($state)),
                TextEntry::make('start_date')->label('من')->date(),
                TextEntry::make('end_date')->label('إلى')->date(),
                TextEntry::make('start_time')->label('من وقت')->placeholder('-'),
                TextEntry::make('end_time')->label('إلى وقت')->placeholder('-'),
                TextEntry::make('days_count')->label('الأيام'),
                TextEntry::make('minutes_count')->label('الدقائق'),
                TextEntry::make('status')->label('الحالة'),
                TextEntry::make('approver.name')->label('اعتمد بواسطة')->placeholder('-'),
                TextEntry::make('approved_at')->label('تاريخ الاعتماد')->dateTime('Y-m-d H:i')->placeholder('-'),
                TextEntry::make('reason')->label('السبب')->placeholder('-'),
                TextEntry::make('review_note')->label('ملاحظة المراجعة')->placeholder('-'),
                ]),
        ]);
    }

    private static function typeLabel(string $state): string
    {
        return match ($state) {
            'annual' => 'سنوية',
            'casual' => 'عارضة',
            'sick' => 'مرضي',
            'bereavement' => 'منحة وفاة',
            'marriage' => 'منحة زواج',
            'mission' => 'مأمورية',
            'permission' => 'إذن',
            default => $state,
        };
    }
}


