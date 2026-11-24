<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class EmployeeImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'كود الموظف',
            'اسم الموظف',
            'كود البصمة',
            'القسم',
            'الوردية الأساسية',
            'الورديات الإضافية',
            'الهاتف',
            'البريد الإلكتروني',
            'تاريخ التعيين',
            'الراتب الأساسي',
            'سعر ساعة الإضافي',
            'التأمينات الاجتماعية',
            'رصيد السنوي',
            'رصيد العارض',
            'رصيد المرضي',
            'نشط',
        ];
    }

    public function array(): array
    {
        return [
            [
                'EMP001',
                'أحمد محمد علي',
                '1',
                'الإدارة',
                'صباحي',
                'مسائي',
                '01000000000',
                'employee@example.com',
                now('Africa/Cairo')->toDateString(),
                7000,
                50,
                0,
                21,
                7,
                30,
                'نعم',
            ],
        ];
    }
}
