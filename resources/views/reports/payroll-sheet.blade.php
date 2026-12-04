<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Report Sheet</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: Tahoma, Arial, sans-serif;
            background: #f4f5f9;
            color: #0f172a;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 14px 18px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 6px 18px rgba(15,23,42,.06);
            border-bottom: 3px solid #818cf8;
            color: #0f172a;
            align-items: center;
        }
        .toolbar .meta {
            margin-inline-end: auto;
            font-size: 13px;
            color: #64748b;
        }
        .toolbar button,
        .toolbar a {
            border: 0;
            border-radius: 12px;
            padding: 10px 16px;
            background: #eef2ff;
            color: #4338ca;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }
        .workspace {
            padding: 18px;
        }
        .sheet {
            width: 194mm;
            min-height: 279mm;
            margin: 0 auto 14px;
            padding: 0;
            background: #fff;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4mm;
            align-items: start;
            align-content: start;
            page-break-after: always;
        }
        .sheet.sheet--compact {
            min-height: auto;
            grid-template-columns: minmax(70mm, 82mm);
            justify-content: start;
            align-content: start;
        }
        .sheet:last-child {
            page-break-after: auto;
        }
        .employee-card {
            border: 0;
            border-radius: 16px;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 88mm;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 6px 18px rgba(15,23,42,.06), inset 0 4px 0 #818cf8;
        }
        .employee-card.employee-card--compact {
            min-height: auto;
            width: 100%;
            max-width: 82mm;
            box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 6px 18px rgba(15,23,42,.06), inset 0 4px 0 #818cf8;
        }
        .receipt-header {
            padding: 4mm 4mm 3.2mm;
            background: #eef2ff;
            border-bottom: 1px solid #e0e7ff;
            padding-top: 5mm;
        }
        .receipt-header__top {
            display: flex;
            align-items: start;
            justify-content: space-between;
            gap: 10px;
        }
        .receipt-title {
            font-size: 13px;
            font-weight: 900;
            color: #3730a3;
            margin: 0 0 4px;
        }
        .receipt-company {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
        }
        .receipt-period,
        .receipt-print-date {
            font-size: 10px;
            color: #475569;
            margin-top: 3px;
        }
        .receipt-net-box {
            min-width: 26mm;
            text-align: center;
            border-radius: 10px;
            padding: 7px 8px;
            background: #fff;
            border: 1px solid #e0e7ff;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.8);
        }
        .receipt-net-box .k {
            font-size: 9px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .receipt-net-box .v {
            font-size: 14px;
            font-weight: 900;
            color: #4338ca;
            line-height: 1.1;
        }
        .receipt-body {
            padding: 3.2mm;
        }
        .receipt-body--full {
            display: flex;
            flex: 1;
            flex-direction: column;
        }
        .employee-head {
            display: flex;
            align-items: start;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
        }
        .employee-name {
            font-size: 14px;
            font-weight: 800;
            line-height: 1.3;
        }
        .employee-sub {
            color: #64748b;
            font-size: 11px;
            margin-top: 3px;
        }
        .employee-net {
            color: #4338ca;
            font-size: 13px;
            font-weight: 800;
            white-space: nowrap;
        }
        .employee-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 5px 10px;
            font-size: 11px;
            align-items: center;
            margin-top: auto;
        }
        .employee-grid .k {
            color: #475569;
        }
        .employee-grid .k.k-total,
        .employee-grid .v.v-total {
            margin-top: 4px;
            padding-top: 6px;
            border-top: 1px solid #c7d2fe;
        }
        .employee-grid .k.k-total {
            font-weight: 900;
            color: #0f172a;
        }
        .employee-grid .v {
            direction: ltr;
            text-align: left;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
        }
        .employee-grid .v.v-total {
            font-weight: 900;
        }
        .plus { color: #047857; }
        .minus { color: #b91c1c; }
        @media print {
            body {
                background: #fff;
            }
            .toolbar {
                display: none;
            }
            .workspace {
                padding: 0;
            }
            .sheet {
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    @php
        $useCompactReceipts = $summary['employees_count'] <= 1;
        $formatMinutesAsTime = static function ($minutes): string {
            $minutes = max(0, (int) round((float) ($minutes ?? 0)));

            return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        };
    @endphp
    <div class="toolbar">
        <div class="meta">
            {{ $run->company->name }} |
            {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }} |
            موظفون: {{ $summary['employees_count'] }} |
            الحالة: {{ \App\Models\PayrollRun::statusLabel($run->status) }}{{ $run->status === 'draft' ? ' (غير نهائي)' : '' }}
        </div>
        <button type="button" onclick="window.print()">طباعة</button>
        <button type="button" onclick="window.print()">حفظ PDF</button>
        <button type="button" onclick="downloadSheetsAsImages()">حفظ صورة</button>
        <a href="{{ route('payroll-reports.excel', ['run' => $run->id] + $filters) }}">Excel</a>
    </div>

    <div class="workspace" id="sheetWorkspace">
        @foreach ($items->chunk(9) as $chunkIndex => $chunk)
            @php $isCompact = $useCompactReceipts; @endphp
            <div class="sheet {{ $isCompact ? 'sheet--compact' : '' }}" data-sheet-index="{{ $chunkIndex + 1 }}">
                @foreach ($chunk as $item)
                    <div class="employee-card {{ $isCompact ? 'employee-card--compact' : '' }}">
                        <div class="receipt-header">
                            <div class="receipt-header__top">
                                <div>
                                    <div class="receipt-title">إيصال صرف مرتب</div>
                                    <div class="employee-name">{{ $item->employee->name }}</div>

                                    {{-- <div class="receipt-company">{{ $run->company->name }}</div> --}}
                                    <div class="receipt-period">{{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</div>
                                    <div class="receipt-print-date">تاريخ الطباعة: {{ now()->format('Y-m-d') }}</div>
                                </div>
                                
                            </div>
                        </div>
                        <div class="receipt-body {{ $isCompact ? '' : 'receipt-body--full' }}">
                        <div class="employee-head">
                            <div>
                                {{-- <div class="employee-name">{{ $item->employee->name }}</div>
                                <div class="employee-sub">{{ $item->employee->employee_code }}</div> --}}
                                <div class="employee-sub">{{ $item->employee->department->name ?? '-' }} / {{ $item->employee->shift->name ?? '-' }}</div>
                            </div>
                            {{-- <div class="employee-net">{{ number_format((float) $item->net_salary, 2) }} EGP</div> --}}
                        </div>

                        <div class="employee-grid">
                            <div class="k">الأساسي</div><div class="v">{{ number_format((float) $item->base_salary, 2) }}</div>
                            <div class="k">الإضافي</div><div class="v plus">{{ number_format((float) $item->overtime_pay, 2) }} ({{ $formatMinutesAsTime(((float) ($item->overtime_hours ?? 0)) * 60) }})</div>
                            <div class="k">المكافأة الشهرية</div><div class="v plus">{{ number_format((float) $item->bonus, 2) }}</div>
<div class="k">المكافأة المدفوعة</div><div class="v plus" style="color:#047857;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</div>
                            <div class="k">خصم التأخير</div><div class="v minus">{{ number_format((float) $item->delay_deduction, 2) }} ({{ $formatMinutesAsTime($item->delay_minutes ?? 0) }})</div>
                            <div class="k">خصم الغياب</div><div class="v minus">{{ number_format((float) $item->absence_deduction, 2) }}</div>
                            <div class="k">التأمينات</div><div class="v minus">{{ number_format((float) $item->insurance_deduction, 2) }}</div>
                            <div class="k">الخصم الإداري</div><div class="v minus">{{ number_format((float) $item->admin_deduction, 2) }}</div>
                            <div class="k">خصم CL</div><div class="v minus">{{ number_format((float) $item->cl_deduction, 2) }}</div>
                            <div class="k">قسط السلفة</div><div class="v minus">{{ number_format((float) $item->loan_deduction, 2) }}</div>
                            <div class="k k-total">صافي الاستحقاق</div><div class="v v-total">{{ number_format((float) $item->net_salary, 2) }}</div>
                        </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <script>
        async function sheetToPng(sheet, fileName) {
            const styleContent = Array.from(document.querySelectorAll('style'))
                .map((style) => style.textContent)
                .join('\n');

            const markup = `
                <svg xmlns="http://www.w3.org/2000/svg" width="1123" height="1587">
                    <foreignObject width="100%" height="100%">
                        <div xmlns="http://www.w3.org/1999/xhtml" style="width:1123px;height:1587px;background:#ffffff;">
                            <style>${styleContent}</style>
                            ${sheet.outerHTML}
                        </div>
                    </foreignObject>
                </svg>
            `;

            const blob = new Blob([markup], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();

            await new Promise((resolve, reject) => {
                img.onload = resolve;
                img.onerror = reject;
                img.src = url;
            });

            const canvas = document.createElement('canvas');
            canvas.width = 1123;
            canvas.height = 1587;

            const context = canvas.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(img, 0, 0);

            URL.revokeObjectURL(url);

            const link = document.createElement('a');
            link.download = fileName;
            link.href = canvas.toDataURL('image/png');
            link.click();
        }

        async function downloadSheetsAsImages() {
            const sheets = Array.from(document.querySelectorAll('.sheet'));

            for (let index = 0; index < sheets.length; index += 1) {
                const sheet = sheets[index];
                const fileName = `payroll-sheet-${index + 1}.png`;
                await sheetToPng(sheet, fileName);
                await new Promise((resolve) => setTimeout(resolve, 250));
            }
        }

        window.addEventListener('load', () => {
            const mode = @json($mode);

            if (mode === 'pdf' || mode === 'print') {
                setTimeout(() => window.print(), 300);
            }

            if (mode === 'image') {
                setTimeout(() => downloadSheetsAsImages(), 400);
            }
        });
    </script>
</body>
</html>

