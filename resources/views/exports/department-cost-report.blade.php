<table>
    <thead>
        <tr><th colspan="13">تقرير تكلفة الأقسام</th></tr>
        <tr><th colspan="13">{{ $run->company->name }} | {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</th></tr>
        <tr>
            <th>القسم</th>
            <th>عدد الموظفين</th>
            <th>الأساسي</th>
            <th>الإضافي</th>
            <th>المكافآت</th>
            <th>التأخير</th>
            <th>الغياب</th>
            <th>التأمينات</th>
            <th>الإداري</th>
            <th>CL</th>
            <th>السلف</th>
            <th>إجمالي الخصومات</th>
            <th>الصافي</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row['department_name'] }}</td>
                <td>{{ $row['employees_count'] }}</td>
                <td>{{ number_format($row['base_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['overtime_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['bonus_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['delay_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['absence_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['insurance_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['admin_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['cl_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['loan_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['deductions_total'], 2, '.', '') }}</td>
                <td>{{ number_format($row['net_total'], 2, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
