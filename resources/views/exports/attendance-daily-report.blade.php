<table>
    <thead>
        <tr><th colspan="11">تقرير الحضور</th></tr>
        <tr><th colspan="11">{{ $companyName }} | {{ $periodLabel }}</th></tr>
        <tr>
            <th>الكود</th>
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
            <tr>
                <td>{{ $row->employee->employee_code ?? '-' }}</td>
                <td>{{ $row->employee->name ?? '-' }}</td>
                <td>{{ $row->employee->department->name ?? '-' }}</td>
                <td>
                    @php
                        $shiftNames = collect([$row->employee->shift?->name])
                            ->merge($row->employee->relationLoaded('shifts') ? $row->employee->shifts->pluck('name') : $row->employee->shifts()->pluck('name'))
                            ->filter()
                            ->unique()
                            ->values();
                    @endphp
                    {{ $shiftNames->isNotEmpty() ? $shiftNames->implode('، ') : '-' }}
                </td>
                <td>{{ $reportService->statusLabel((string) $row->status) }}</td>
                <td>{{ $row->check_in_time?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ $row->check_out_time?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ (int) $row->late_minutes }}</td>
                <td>{{ (int) $row->early_leave_minutes }}</td>
                <td>{{ (int) $row->overtime_minutes }}</td>
                <td>{{ $row->overtimeApprover?->name ?? ($row->overtime_approved_at ? 'معتمد' : '-') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
