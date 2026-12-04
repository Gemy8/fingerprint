<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير الحضور</title>
    <style>
        body { margin:0; font-family:Tahoma, Arial, sans-serif; background:#eef1f6; color:#0f172a; }
        .toolbar { position:sticky; top:0; z-index:20; display:flex; gap:10px; flex-wrap:wrap; align-items:center; padding:14px 18px; background:rgba(15,23,42,.94); color:#fff; }
        .toolbar .meta { margin-inline-end:auto; font-size:13px; color:#cbd5e1; }
        .toolbar button, .toolbar a { border:0; border-radius:10px; padding:10px 16px; background:#fff; color:#0f172a; text-decoration:none; font-size:13px; font-weight:700; cursor:pointer; }
        .page { width:min(1280px, calc(100% - 32px)); margin:18px auto; background:#fff; border-radius:18px; box-shadow:0 1px 2px rgba(15,23,42,.05), 0 8px 24px -12px rgba(79,70,229,.18); overflow:hidden; }
        .head { padding:20px 22px 16px; border-bottom:1px solid #eef2f7; background:#ffffff; box-shadow: inset 0 4px 0 #6366f1; }
        .title { font-size:22px; font-weight:800; color:#1e293b; }
        .sub { margin-top:6px; color:#64748b; font-size:13px; }
        .summary { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; padding:18px 22px; }
        .card { --rc-accent:#818cf8; background:#ffffff; border:1px solid #eef2f7; border-radius:14px; padding:12px 14px 10px; box-shadow: inset 0 3px 0 var(--rc-accent); }
        .card .k { color:#64748b; font-size:12px; font-weight:600; margin-bottom:6px; }
        .card .v { font-size:22px; font-weight:800; color:#0f172a; }
        .card.good .v { color:#166534; }
        .card.warn .v { color:#b45309; }
        .card.bad .v { color:#b91c1c; }
        .table-wrap { overflow:auto; padding:0 22px 20px; }
        table { width:100%; min-width:1320px; border-collapse:collapse; font-size:13px; }
        th, td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        th { background:#eef6fa; color:#47606f; font-weight:700; font-size:12px; }
        tbody tr:nth-child(even) td { background:#f8fafc; }
        .num { text-align:center; direction:ltr; font-variant-numeric:tabular-nums; }
        .emp-name { font-weight:700; }
        .badge { display:inline-flex; border-radius:999px; padding:4px 9px; font-size:12px; font-weight:700; margin:1px; }
        @media print {
            body { background:#fff; }
            .toolbar { display:none; }
            .page { width:100%; margin:0; border-radius:0; box-shadow:none; }
            .head { box-shadow:none; border-top:4px solid #6366f1; }
        }
    </style>
</head>
<body>
    @php
        $isRange = ($filters['report_type'] ?? 'daily') === 'range';
    @endphp

    <div class="toolbar">
        <div class="meta">{{ $company->name }} | {{ $reportService->periodLabel($filters) }} | السجلات: {{ $summary['count'] }}</div>
        <button type="button" onclick="window.print()">طباعة</button>
        <button type="button" onclick="window.print()">حفظ PDF</button>
        <button type="button" onclick="downloadTableAsImage()">حفظ صورة</button>
    </div>

    <div class="page" id="captureArea">
        <div class="head">
            <div class="title">تقرير الحضور</div>
            <div class="sub">{{ $company->name }} | {{ $reportService->periodLabel($filters) }}</div>
        </div>

        <div class="summary">
            <div class="card" style="--rc-accent:#818cf8;"><div class="k">إجمالي السجلات</div><div class="v">{{ $summary['count'] }}</div></div>
            <div class="card good" style="--rc-accent:#6bbf9a;"><div class="k">الحاضرون</div><div class="v">{{ $summary['present'] }}</div></div>
            <div class="card warn" style="--rc-accent:#e3b56e;"><div class="k">المتأخرون</div><div class="v">{{ $summary['late'] }}</div></div>
            <div class="card bad" style="--rc-accent:#dc8b87;"><div class="k">الغياب</div><div class="v">{{ $summary['absent'] }}</div></div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @if ($isRange)
                            <th class="num">التاريخ</th>
                        @endif
                        <th>كود البصمة</th>
                        <th>الموظف</th>
                        <th>القسم</th>
                        <th>الوردية</th>
                        <th>الحالة</th>
                        <th class="num">الدخول</th>
                        <th class="num">الخروج</th>
                        <th class="num">التأخير</th>
                        <th class="num">الخروج المبكر</th>
                        <th class="num">الإضافي</th>
                        <th>اعتماد الإضافي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $rowShift = $row->shift ?? $row->employee->shift;
                            $badges = \App\Filament\Resources\Attendances\Tables\AttendancesTable::statusBadgesForRecord($row, (string) $row->status);
                        @endphp
                        <tr>
                            @if ($isRange)
                                <td class="num">{{ $row->work_date?->format('Y-m-d') ?? '-' }}</td>
                            @endif
                            <td>{{ $reportService->fingerprintCode($row) }}</td>
                            <td class="emp-name">{{ $row->employee->name ?? '-' }}</td>
                            <td>{{ $row->employee->department->name ?? '-' }}</td>
                            <td>{{ $rowShift?->name ?? '-' }}</td>
                            <td>
                                @foreach ($badges as $badge)
                                    <span class="badge" style="background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};">{{ $badge['label'] }}</span>
                                @endforeach
                            </td>
                            <td class="num">{{ $row->check_in_time?->format('H:i') ?? '-' }}</td>
                            <td class="num">{{ $row->check_out_time?->format('H:i') ?? '-' }}</td>
                            <td class="num">{{ $reportService->formatMinutes($row->late_minutes) }}</td>
                            <td class="num">{{ $reportService->formatMinutes($row->early_leave_minutes) }}</td>
                            <td class="num">{{ $reportService->formatMinutes($row->overtime_minutes) }}</td>
                            <td>{{ $row->overtimeApprover?->name ?? ($row->overtime_approved_at ? 'معتمد' : '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        async function downloadTableAsImage() {
            const node = document.getElementById('captureArea');
            const styleContent = Array.from(document.querySelectorAll('style')).map((style) => style.textContent).join('\n');
            const markup = `<svg xmlns="http://www.w3.org/2000/svg" width="1400" height="1200"><foreignObject width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml" style="width:1400px;height:1200px;background:#ffffff;"><style>${styleContent}</style>${node.outerHTML}</div></foreignObject></svg>`;
            const blob = new Blob([markup], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            await new Promise((resolve, reject) => { img.onload = resolve; img.onerror = reject; img.src = url; });
            const canvas = document.createElement('canvas');
            canvas.width = 1400;
            canvas.height = 1200;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0);
            URL.revokeObjectURL(url);
            const link = document.createElement('a');
            link.download = 'attendance-report.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        }

        window.addEventListener('load', () => {
            const mode = @json($mode);
            if (mode === 'pdf' || mode === 'print') setTimeout(() => window.print(), 250);
            if (mode === 'image') setTimeout(() => downloadTableAsImage(), 350);
        });
    </script>
</body>
</html>
