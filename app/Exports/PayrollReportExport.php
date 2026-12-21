<?php

namespace App\Exports;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\PayrollReportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * تصدير كشف المرتبات إلى Excel: كل موظفي الكشف بمفردات مرتباتهم وإجماليات الأعمدة.
 *
 * التصدير بيتبني كبيانات (FromArray) مش صفحة HTML، لأن قارئ الـ HTML في PhpSpreadsheet
 * بيرفض الملف لو أول بايت فيه علامة BOM (وده اللي كان بيوقّع التصدير)، وكمان الأرقام
 * بتطلع نص مش رقم فمبتتجمعش في Excel. كده كل المبالغ بتطلع أرقام حقيقية بتتنسق 0.00.
 *
 * ملاحظة: باني الكلاس بياخد نفس بارامترات النداء القديمة (summary / reportService)
 * حتى لا يحتاج PayrollReportController أي تعديل.
 */
class PayrollReportExport implements FromArray, WithColumnWidths, WithEvents
{
    private const HEADER_ROW = 3;

    private const FIRST_DATA_ROW = 4;

    private const LAST_COLUMN = 'P';

    private const HEADINGS = [
        'الكود',
        'الموظف',
        'القسم',
        'الوردية',
        'الأساسي',
        'الإضافي',
        'المكافأة الشهرية',
        'مكافأة مدفوعة',
        'خصم التأخير',
        'خصم الخروج المبكر',
        'خصم الغياب',
        'التأمينات',
        'الخصم الإداري',
        'خصم CL',
        'قسط السلفة',
        'الصافي',
    ];

    public function __construct(
        protected PayrollRun $run,
        protected Collection $items,
        protected array $summary,
        protected PayrollReportService $reportService,
    ) {
    }

    public function array(): array
    {
        $rows = [
            ['تقرير المرتبات'],
            [$this->subtitle()],
            self::HEADINGS,
        ];

        foreach ($this->items as $item) {
            $rows[] = $this->itemRow($item);
        }

        $rows[] = $this->totalsRow();

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 30,
            'C' => 20,
            'D' => 28,
            'E' => 17,
            'F' => 15,
            'G' => 19,
            'H' => 17,
            'I' => 17,
            'J' => 21,
            'K' => 17,
            'L' => 17,
            'M' => 19,
            'N' => 13,
            'O' => 17,
            'P' => 17,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(self::FIRST_DATA_ROW, $sheet->getHighestRow());
                $headerRange = 'A' . self::HEADER_ROW . ':' . self::LAST_COLUMN . self::HEADER_ROW;
                $totalsRange = 'A' . $lastRow . ':' . self::LAST_COLUMN . $lastRow;
                $numbersRange = 'E' . self::FIRST_DATA_ROW . ':' . self::LAST_COLUMN . $lastRow;

                // عنوان التقرير والترويسة على عرض الجدول كله.
                $sheet->mergeCells('A1:' . self::LAST_COLUMN . '1');
                $sheet->mergeCells('A2:' . self::LAST_COLUMN . '2');

                // كشف عربي: من اليمين لليسار، وعناوين الأعمدة ثابتة أثناء التمرير.
                $sheet->setRightToLeft(true);
                $sheet->freezePane('A' . self::FIRST_DATA_ROW);

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('A2')->getFont()->setBold(true);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle($headerRange)->getFont()->setBold(true)->setSize(10);
                $sheet->getStyle($headerRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('EEF2FF');
                $sheet->getStyle($headerRange)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
                $sheet->getStyle($headerRange)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);
                $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(42);

                $sheet->getStyle($totalsRange)->getFont()->setBold(true);
                $sheet->getStyle($totalsRange)->getBorders()->getTop()
                    ->setBorderStyle(Border::BORDER_THIN);

                $sheet->getStyle($numbersRange)->getNumberFormat()->setFormatCode('#,##0.00');

                // الطباعة: عرضي، وكل الأعمدة في صفحة واحدة.
                $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
            },
        ];
    }

    private function subtitle(): string
    {
        $company = $this->run->company?->name ?? '-';
        $period = $this->run->period_start->format('Y-m-d') . ' إلى ' . $this->run->period_end->format('Y-m-d');
        $status = PayrollRun::statusLabel($this->run->status);

        return $company . ' | ' . $period . ' | الحالة: ' . $status . ' | عدد الموظفين: ' . $this->items->count();
    }

    private function itemRow(PayrollItem $item): array
    {
        $employee = $item->employee;

        return [
            $employee?->employee_code,
            $employee?->name,
            $employee?->department?->name ?? '-',
            $employee?->shift?->name ?? '-',
            $this->amount($item->base_salary),
            $this->amount($item->overtime_pay),
            $this->amount($item->bonus),
            $this->amount($item->paid_bonus_total),
            $this->amount($item->delay_deduction),
            $this->amount($item->early_leave_deduction),
            $this->amount($item->absence_deduction),
            $this->amount($item->insurance_deduction),
            $this->amount($item->admin_deduction),
            $this->amount($item->cl_deduction),
            $this->amount($item->loan_deduction),
            $this->amount($item->net_salary),
        ];
    }

    private function totalsRow(): array
    {
        return [
            '',
            'الإجماليات (' . $this->items->count() . ' موظف)',
            '',
            '',
            $this->total('base_salary'),
            $this->total('overtime_pay'),
            $this->total('bonus'),
            $this->total('paid_bonus_total'),
            $this->total('delay_deduction'),
            $this->total('early_leave_deduction'),
            $this->total('absence_deduction'),
            $this->total('insurance_deduction'),
            $this->total('admin_deduction'),
            $this->total('cl_deduction'),
            $this->total('loan_deduction'),
            $this->total('net_salary'),
        ];
    }

    private function total(string $field): float
    {
        return round((float) $this->items->sum(
            fn (PayrollItem $item): float => (float) ($item->{$field} ?? 0)
        ), 2);
    }

    private function amount(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }
}
