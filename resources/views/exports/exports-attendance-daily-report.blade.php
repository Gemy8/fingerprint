<table>
    <thead>
        <tr><th colspan="11">تقرير الحضور</th></tr>
        <tr><th colspan="11">{{ $companyName }} | {{ $periodLabel }}</th></tr>
        <tr>
            <th>كود البصمة</th>
            <th>الموظف</th>
            <th>القسم</th>
            <th>الوردية</th>
            <th>الحالة</th>
            <th>الدخول</th>
            <th>الخروج</th>
            <th>التأخير</th>
            <th>الخروج المبكر</th>
            <th>الإضافي</th>
            <th>اعتماد الإضافي</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            @php
                $rowShift = $row->shift ?? $row->employee->shift;
            @endphp
            <tr>
                <td>{{ $reportService->fingerprintCode($row) }}</td>
                <td>{{ $row->employee->name ?? '-' }}</td>
                <td>{{ $row->employee->department->name ?? '-' }}</td>
                <td>{{ $rowShift?->name ?? '-' }}</td>
                <td>{{ $reportService->rowStatusLabel($row) }}</td>
                <td>{{ $row->check_in_time?->format('H:i') ?? '-' }}</td>
                <td>{{ $row->check_out_time?->format('H:i') ?? '-' }}</td>
                <td>{{ $reportService->formatMinutes($row->late_minutes) }}</td>
                <td>{{ $reportService->formatMinutes($row->early_leave_minutes) }}</td>
                <td>{{ $reportService->formatMinutes($row->overtime_minutes) }}</td>
                <td>{{ $row->overtimeApprover?->name ?? ($row->overtime_approved_at ? 'معتمد' : '-') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
