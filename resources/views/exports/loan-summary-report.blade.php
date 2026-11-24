<table>
    <thead>
        <tr><th colspan="10">تقرير السلف</th></tr>
        <tr><th colspan="10">{{ $companyName }} | حتى {{ $asOfDate->format('Y-m-d') }}</th></tr>
        <tr>
            <th>الموظف</th>
            <th>الكود</th>
            <th>القسم</th>
            <th>الحالة</th>
            <th>قيمة السلفة</th>
            <th>القسط الشهري</th>
            <th>أقساط مسددة</th>
            <th>المسدد</th>
            <th>المتبقي</th>
            <th>المستحق حتى التاريخ</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row['employee_name'] }}</td>
                <td>{{ $row['employee_code'] }}</td>
                <td>{{ $row['department_name'] }}</td>
                <td>{{ $row['is_active'] ? 'نشطة' : 'غير نشطة' }}</td>
                <td>{{ number_format($row['amount'], 2, '.', '') }}</td>
                <td>{{ number_format($row['monthly_installment'], 2, '.', '') }}</td>
                <td>{{ $row['deducted_count'] }}</td>
                <td>{{ number_format($row['deducted_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['remaining_balance'], 2, '.', '') }}</td>
                <td>{{ number_format($row['due_this_month'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
