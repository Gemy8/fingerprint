<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Report</title>
    <style>
        body { margin:0; font-family:Tahoma, Arial, sans-serif; background:#e5e7eb; color:#0f172a; }
        .toolbar { position:sticky; top:0; z-index:20; display:flex; gap:10px; flex-wrap:wrap; align-items:center; padding:14px 18px; background:rgba(15,23,42,.94); color:#fff; }
        .toolbar .meta { margin-inline-end:auto; font-size:13px; color:#cbd5e1; }
        .toolbar button, .toolbar a { border:0; border-radius:8px; padding:10px 14px; background:#fff; color:#0f172a; text-decoration:none; font-size:13px; font-weight:700; cursor:pointer; }
        .page { width:min(1280px, calc(100% - 32px)); margin:18px auto; background:#fff; border-radius:12px; border:1px solid #dbe2ea; overflow:hidden; }
        .head { padding:18px; border-bottom:1px solid #e2e8f0; background:#f8fafc; }
        .title { font-size:22px; font-weight:800; }
        .sub { margin-top:6px; color:#64748b; font-size:13px; }
        .summary { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; padding:18px; }
        .card { border:1px solid #e2e8f0; border-radius:10px; padding:12px; }
        .card .k { color:#64748b; font-size:12px; margin-bottom:6px; }
        .card .v { font-size:22px; font-weight:800; }
        .table-wrap { overflow:auto; padding:0 18px 18px; }
        table { width:100%; min-width:1200px; border-collapse:collapse; font-size:13px; }
        th, td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        th { background:#f8fafc; color:#475569; font-weight:700; }
        .num { text-align:center; direction:ltr; font-variant-numeric:tabular-nums; }
        .state { display:inline-flex; border-radius:999px; padding:4px 10px; font-size:12px; font-weight:700; }
        .state.active { background:#dcfce7; color:#166534; }
        .state.inactive { background:#fee2e2; color:#b91c1c; }
        @media print { body { background:#fff; } .toolbar { display:none; } .page { width:100%; margin:0; border:0; border-radius:0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="meta">{{ $company->name }} | حتى {{ $filters['as_of_date'] }} | السلف: {{ $summary['count'] }}</div>
        <button type="button" onclick="window.print()">طباعة</button>
        <button type="button" onclick="window.print()">حفظ PDF</button>
        <button type="button" onclick="downloadLoanImage()">حفظ صورة</button>
    </div>

    <div class="page" id="captureArea">
        <div class="head">
            <div class="title">تقرير السلف</div>
            <div class="sub">{{ $company->name }} | حتى {{ $filters['as_of_date'] }}</div>
        </div>

        <div class="summary">
            <div class="card"><div class="k">عدد السلف</div><div class="v">{{ $summary['count'] }}</div></div>
            <div class="card"><div class="k">السلف النشطة</div><div class="v">{{ $summary['active_count'] }}</div></div>
            <div class="card"><div class="k">إجمالي المسدد</div><div class="v">{{ number_format($summary['deducted_total'], 2) }} EGP</div></div>
            <div class="card"><div class="k">إجمالي المتبقي</div><div class="v">{{ number_format($summary['remaining_total'], 2) }} EGP</div></div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الموظف</th>
                        <th>الكود</th>
                        <th>القسم</th>
                        <th>الحالة</th>
                        <th class="num">قيمة السلفة</th>
                        <th class="num">القسط الشهري</th>
                        <th class="num">أقساط مسددة</th>
                        <th class="num">المسدد</th>
                        <th class="num">المتبقي</th>
                        <th class="num">المستحق حتى التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['employee_name'] }}</td>
                            <td>{{ $row['employee_code'] }}</td>
                            <td>{{ $row['department_name'] }}</td>
                            <td><span class="state {{ $row['is_active'] ? 'active' : 'inactive' }}">{{ $row['is_active'] ? 'نشطة' : 'غير نشطة' }}</span></td>
                            <td class="num">{{ number_format($row['amount'], 2) }}</td>
                            <td class="num">{{ number_format($row['monthly_installment'], 2) }}</td>
                            <td class="num">{{ $row['deducted_count'] }}</td>
                            <td class="num">{{ number_format($row['deducted_total'], 2) }}</td>
                            <td class="num">{{ number_format($row['remaining_balance'], 2) }}</td>
                            <td class="num">{{ number_format($row['due_this_month'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        async function downloadLoanImage() {
            const node = document.getElementById('captureArea');
            const styleContent = Array.from(document.querySelectorAll('style')).map((style) => style.textContent).join('\n');
            const markup = `<svg xmlns="http://www.w3.org/2000/svg" width="1400" height="1100"><foreignObject width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml" style="width:1400px;height:1100px;background:#ffffff;"><style>${styleContent}</style>${node.outerHTML}</div></foreignObject></svg>`;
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
            link.download = 'loan-report.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        }

        window.addEventListener('load', () => {
            const mode = @json($mode);
            if (mode === 'pdf' || mode === 'print') setTimeout(() => window.print(), 250);
            if (mode === 'image') setTimeout(() => downloadLoanImage(), 350);
        });
    </script>
</body>
</html>
