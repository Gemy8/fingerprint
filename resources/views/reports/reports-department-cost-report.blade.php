<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Cost Report</title>
    <style>
        body { margin:0; font-family:Tahoma, Arial, sans-serif; background:#f4f5f9; color:#0f172a; }
        .toolbar { position:sticky; top:0; z-index:20; display:flex; gap:10px; flex-wrap:wrap; align-items:center; padding:14px 18px; background:#fff; color:#334155; box-shadow:0 1px 4px rgba(15,23,42,.08); }
        .toolbar .meta { margin-inline-end:auto; font-size:13px; color:#64748b; }
        .toolbar button, .toolbar a { border:0; border-radius:12px; padding:10px 16px; background:#eef2ff; color:#4f46e5; text-decoration:none; font-size:13px; font-weight:700; cursor:pointer; }
        .toolbar button:hover { background:#e0e7ff; }
        .page { width:min(1280px, calc(100% - 32px)); margin:20px auto; background:#fff; border-radius:18px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,.06), 0 8px 24px rgba(15,23,42,.06), inset 0 4px 0 #818cf8; }
        .head { padding:22px 20px 16px; border-bottom:1px solid #eef2f7; background:#fafbff; }
        .title { font-size:22px; font-weight:800; color:#1e293b; }
        .sub { margin-top:6px; color:#64748b; font-size:13px; }
        .summary { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; padding:18px; }
        .card { border-radius:14px; padding:12px 14px; background:#f8fafc; box-shadow:inset 0 3px 0 #818cf8; }
        .card:nth-child(2) { box-shadow:inset 0 3px 0 #72a9c8; background:#eef6fa; }
        .card:nth-child(3) { box-shadow:inset 0 3px 0 #e3b56e; background:#fbf5e9; }
        .card:nth-child(4) { box-shadow:inset 0 3px 0 #6bbf9a; background:#edf8f2; }
        .card .k { color:#64748b; font-size:12px; margin-bottom:6px; }
        .card .v { font-size:20px; font-weight:800; color:#1e293b; }
        .table-wrap { overflow:auto; padding:0 18px 18px; }
        table { width:100%; min-width:1320px; border-collapse:collapse; font-size:13px; }
        th, td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        th { background:#eef6fa; color:#334155; font-weight:700; }
        tbody tr:nth-child(even) td { background:#fafbfd; }
        .num { text-align:center; direction:ltr; font-variant-numeric:tabular-nums; }
        .state { display:inline-flex; border-radius:999px; padding:4px 10px; font-size:12px; font-weight:700; }
        .state.active { background:#edf8f2; color:#2f855a; }
        .state.inactive { background:#fbeeee; color:#c05656; }
        @media print { body { background:#fff; } .toolbar { display:none; } .page { width:100%; margin:0; border-radius:0; box-shadow:none; } .card, th { -webkit-print-color-adjust:exact; print-color-adjust:exact; } }
        @media (max-width: 800px) { .summary { grid-template-columns:1fr 1fr; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="meta">{{ $run->company->name }} | {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</div>
        <button type="button" onclick="window.print()">طباعة</button>
        <button type="button" onclick="window.print()">حفظ PDF</button>
        <button type="button" onclick="downloadDepartmentImage()">حفظ صورة</button>
    </div>

    <div class="page" id="captureArea">
        <div class="head">
            <div class="title">تقرير تكلفة الأقسام</div>
            <div class="sub">{{ $run->company->name }} | {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</div>
        </div>

        <div class="summary">
            <div class="card"><div class="k">عدد الأقسام</div><div class="v">{{ $summary['departments_count'] }}</div></div>
            <div class="card"><div class="k">عدد الموظفين</div><div class="v">{{ $summary['employees_count'] }}</div></div>
            <div class="card"><div class="k">إجمالي الخصومات</div><div class="v">{{ number_format($summary['deductions_total'], 2) }} EGP</div></div>
            <div class="card"><div class="k">إجمالي الصافي</div><div class="v">{{ number_format($summary['net_total'], 2) }} EGP</div></div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>القسم</th>
                        <th class="num">عدد الموظفين</th>
                        <th class="num">الأساسي</th>
                        <th class="num">الإضافي</th>
                        <th class="num">المكافآت</th>
                        <th class="num">التأخير</th>
                        <th class="num">الغياب</th>
                        <th class="num">التأمينات</th>
                        <th class="num">الإداري</th>
                        <th class="num">CL</th>
                        <th class="num">السلف</th>
                        <th class="num">إجمالي الخصومات</th>
                        <th class="num">الصافي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['department_name'] }}</td>
                            <td class="num">{{ $row['employees_count'] }}</td>
                            <td class="num">{{ number_format($row['base_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['overtime_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['bonus_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['delay_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['absence_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['insurance_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['admin_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['cl_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['loan_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['deductions_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['net_total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        async function downloadDepartmentImage() {
            const node = document.getElementById('captureArea');
            const styleContent = Array.from(document.querySelectorAll('style')).map((style) => style.textContent).join('\n');
            const markup = `<svg xmlns="http://www.w3.org/2000/svg" width="1400" height="1100"><foreignObject width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml" style="width:1400px;height:1100px;background:#ffffff;"><style>
        body { margin:0; font-family:Tahoma, Arial, sans-serif; background:#f4f5f9; color:#0f172a; }
        .toolbar { position:sticky; top:0; z-index:20; display:flex; gap:10px; flex-wrap:wrap; align-items:center; padding:14px 18px; background:#fff; color:#334155; box-shadow:0 1px 4px rgba(15,23,42,.08); }
        .toolbar .meta { margin-inline-end:auto; font-size:13px; color:#64748b; }
        .toolbar button, .toolbar a { border:0; border-radius:12px; padding:10px 16px; background:#eef2ff; color:#4f46e5; text-decoration:none; font-size:13px; font-weight:700; cursor:pointer; }
        .toolbar button:hover { background:#e0e7ff; }
        .page { width:min(1280px, calc(100% - 32px)); margin:20px auto; background:#fff; border-radius:18px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,.06), 0 8px 24px rgba(15,23,42,.06), inset 0 4px 0 #818cf8; }
        .head { padding:22px 20px 16px; border-bottom:1px solid #eef2f7; background:#fafbff; }
        .title { font-size:22px; font-weight:800; color:#1e293b; }
        .sub { margin-top:6px; color:#64748b; font-size:13px; }
        .summary { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; padding:18px; }
        .card { border-radius:14px; padding:12px 14px; background:#f8fafc; box-shadow:inset 0 3px 0 #818cf8; }
        .card:nth-child(2) { box-shadow:inset 0 3px 0 #72a9c8; background:#eef6fa; }
        .card:nth-child(3) { box-shadow:inset 0 3px 0 #e3b56e; background:#fbf5e9; }
        .card:nth-child(4) { box-shadow:inset 0 3px 0 #6bbf9a; background:#edf8f2; }
        .card .k { color:#64748b; font-size:12px; margin-bottom:6px; }
        .card .v { font-size:20px; font-weight:800; color:#1e293b; }
        .table-wrap { overflow:auto; padding:0 18px 18px; }
        table { width:100%; min-width:1320px; border-collapse:collapse; font-size:13px; }
        th, td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        th { background:#eef6fa; color:#334155; font-weight:700; }
        tbody tr:nth-child(even) td { background:#fafbfd; }
        .num { text-align:center; direction:ltr; font-variant-numeric:tabular-nums; }
        .state { display:inline-flex; border-radius:999px; padding:4px 10px; font-size:12px; font-weight:700; }
        .state.active { background:#edf8f2; color:#2f855a; }
        .state.inactive { background:#fbeeee; color:#c05656; }
        @media print { body { background:#fff; } .toolbar { display:none; } .page { width:100%; margin:0; border-radius:0; box-shadow:none; } .card, th { -webkit-print-color-adjust:exact; print-color-adjust:exact; } }
        @media (max-width: 800px) { .summary { grid-template-columns:1fr 1fr; } }
    </style>${node.outerHTML}</div></foreignObject></svg>`;
            const blob = new Blob([markup], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            await new Promise((resolve, reject) => { img.onload = resolve; img.onerror = reject; img.src = url; });
            const canvas = document.createElement('canvas');
            canvas.width = 1400;
            canvas.height = 1100;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0);
            URL.revokeObjectURL(url);
            const link = document.createElement('a');
            link.download = 'department-cost-report.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        }

        window.addEventListener('load', () => {
            const mode = @json($mode);
            if (mode === 'pdf' || mode === 'print') setTimeout(() => window.print(), 250);
            if (mode === 'image') setTimeout(() => downloadDepartmentImage(), 350);
        });
    </script>
</body>
</html>

