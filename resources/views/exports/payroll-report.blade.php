<table>
    <thead>
        <tr>
            <th colspan="16">تقرير المرتبات</th>
        </tr>
        <tr>
            <th colspan="16">{{ $run->company->name }} | {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</th>
        </tr>
        <tr>
            <th>الكود</th>
            <th>الموظف</th>
            <th>القسم</th>
            <th>الوردية</th>
            <th>الأساسي</th>
            <th>الإضافي</th>
            <th>المكافأة الشهرية</th>
            <th>مكافأة مدفوعة</th>
            <th>خصم التأخير</th>
            <th>خصم الخروج المبكر</th>
            <th>خصم الغياب</th>
            <th>التأمينات</th>
            <th>الخصم الإداري</th>
            <th>خصم CL</th>
            <th>قسط السلفة</th>
            <th>الصافي</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
            <tr>
                <td>{{ $item->employee->employee_code }}</td>
                <td>{{ $item->employee->name }}</td>
                <td>{{ $item->employee->department->name ?? '-' }}</td>
                <td>{{ $item->employee->shift->name ?? '-' }}</td>
                <td>{{ number_format((float) $item->base_salary, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->overtime_pay, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->bonus, 2, '.', '') }}</td>
                <td>{{ number_format((float) ($item->paid_bonus_total ?? 0), 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->delay_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->early_leave_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->absence_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->insurance_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->admin_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->cl_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->loan_deduction, 2, '.', '') }}</td>
                <td>{{ number_format((float) $item->net_salary, 2, '.', '') }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="4">الإجماليات</td>
            <td>{{ number_format((float) $items->sum('base_salary'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $summary['overtime_total'], 2, '.', '') }}</td>
            <td>{{ number_format((float) $summary['bonus_total'], 2, '.', '') }}</td>
            <td>{{ number_format((float) $summary['paid_bonus_total'], 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('delay_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('early_leave_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('absence_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('insurance_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('admin_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('cl_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $items->sum('loan_deduction'), 2, '.', '') }}</td>
            <td>{{ number_format((float) $summary['net_total'], 2, '.', '') }}</td>
        </tr>
    </tbody>
</table>

