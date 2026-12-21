<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@if ($items->count() === 1) كشف راتب - {{ $items->first()->employee->name ?? '' }} @else كشوف رواتب - {{ $run->company->name ?? '' }} @endif</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #eef0f6;
            color: #0f172a;
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            font-size: 14px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* شريط الأدوات (لا يظهر في الطباعة) */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            background: #fff;
            border-bottom: 3px solid #818cf8;
            box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 6px 18px rgba(15,23,42,.06);
        }
        .toolbar .meta { margin-inline-end: auto; font-size: 12.5px; color: #64748b; }
        .toolbar .meta b { color: #0f172a; }
        .toolbar button {
            border: 0;
            border-radius: 12px;
            padding: 9px 16px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            background: #eef2ff;
            color: #4338ca;
        }
        .toolbar button.primary { background: #6366f1; color: #fff; box-shadow: 0 4px 12px rgba(99,102,241,.28); }
        .toolbar button.ghost { background: #fff; color: #475569; box-shadow: inset 0 0 0 1px #e2e8f0; }

        .workspace { padding: 16px; }

        /* ورقة A4 */
        .sheet {
            position: relative;
            width: 190mm;
            min-height: 277mm;
            margin: 0 auto 16px;
            padding: 11mm 11mm 9mm;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 10px 30px rgba(15,23,42,.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .sheet:last-child { margin-bottom: 0; }

        /* ترويسة الشركة */
        .doc-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 10px;
            border-bottom: 3px solid #eef2ff;
        }
        .brand { display: flex; align-items: flex-start; gap: 10px; }
        .brand-logo {
            width: 58px;
            height: 58px;
            object-fit: contain;
            border-radius: 12px;
            background: #fff;
        }
        .brand-name { font-size: 18px; font-weight: 800; line-height: 1.3; color: #0f172a; }
        .brand-line { font-size: 11px; color: #64748b; margin-top: 3px; }
        .doc-title { text-align: left; }
        .doc-title-main { font-size: 20px; font-weight: 900; color: #4338ca; line-height: 1.2; }
        .doc-title-sub { font-size: 9px; letter-spacing: 2.5px; color: #94a3b8; font-weight: 700; margin-top: 2px; }
        .doc-period {
            display: inline-block;
            margin-top: 7px;
            padding: 4px 12px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            font-size: 11.5px;
            font-weight: 700;
        }

        /* شريط المستند */
        .doc-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 12px;
            background: #f8fafc;
            box-shadow: inset 0 0 0 1px #eef2f7;
        }
        .doc-meta .item { font-size: 11px; color: #64748b; }
        .doc-meta .item b { color: #0f172a; font-weight: 700; margin-inline-start: 5px; }
        .doc-meta .sep { width: 1px; height: 14px; background: #e2e8f0; }
        .doc-meta .spacer { margin-inline-start: auto; }

        .chip {
            display: inline-block;
            padding: 3px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
        }
        .chip.draft { color: #92400e; background: #fef3c7; }
        .chip.approved { color: #047857; background: #d1fae5; }
        .chip.paid { color: #0369a1; background: #e0f2fe; }

        /* بيانات الموظف */
        .block { margin-top: 12px; }
        .block-head {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 800;
            color: #3730a3;
            margin-bottom: 8px;
        }
        .block-head::before {
            content: '';
            width: 4px;
            height: 14px;
            border-radius: 999px;
            background: #818cf8;
        }
        .emp-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1px;
            background: #eef2f7;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: inset 0 0 0 1px #eef2f7;
        }
        .emp-cell { background: #fff; padding: 9px 11px; }
        .emp-cell.span-2 { grid-column: span 2; }
        .emp-cell .k { display: block; font-size: 10px; color: #94a3b8; margin-bottom: 2px; }
        .emp-cell .v { display: block; font-size: 13px; font-weight: 700; color: #0f172a; }

        /* جدولا الاستحقاقات والخصومات */
        .money-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 12px;
            align-items: stretch;
        }
        .money-table {
            display: flex;
            flex-direction: column;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: inset 0 0 0 1px #eef2f7;
        }
        .money-table table { width: 100%; height: 100%; border-collapse: collapse; }
        .money-table caption {
            caption-side: top;
            text-align: right;
            padding: 7px 11px;
            font-size: 12px;
            font-weight: 800;
        }
        .money-table.earn caption { background: #ecfdf5; color: #047857; border-top: 3px solid #6ee7b7; }
        .money-table.deduct caption { background: #fef2f2; color: #b91c1c; border-top: 3px solid #fca5a5; }
        .money-table th, .money-table td {
            padding: 7px 11px;
            font-size: 12.5px;
            border-bottom: 1px solid #f1f5f9;
            text-align: right;
        }
        .money-table th {
            font-size: 10px;
            font-weight: 700;
            color: #94a3b8;
            padding-top: 2px;
            padding-bottom: 5px;
        }
        .money-table th.num, .money-table td.num {
            text-align: left;
            direction: ltr;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .money-table td.detail { color: #64748b; font-size: 10.5px; white-space: nowrap; }
        .money-table tr.total td {
            border-bottom: 0;
            border-top: 2px solid #e2e8f0;
            background: #fafbff;
            font-weight: 800;
            font-size: 12px;
        }
        .money-table.earn tr.total td { color: #047857; }
        .money-table.deduct tr.total td { color: #b91c1c; }
        .money-table td.zero { color: #cbd5e1; }

        /* الصافي */
        .net-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 12px;
            padding: 12px 16px;
            border-radius: 14px;
            background: #eef2ff;
            border-top: 3px solid #818cf8;
        }
        .net-box .label { font-size: 12.5px; font-weight: 800; color: #3730a3; }
        .net-box .label small { display: block; font-size: 10px; font-weight: 600; color: #64748b; margin-top: 3px; }
        .net-box .value {
            font-size: 28px;
            font-weight: 900;
            color: #4338ca;
            direction: ltr;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .net-box .value small { font-size: 12px; font-weight: 700; color: #6366f1; margin-inline-start: 4px; }

        .words {
            margin-top: 8px;
            padding: 9px 12px;
            border-radius: 12px;
            background: #f8fafc;
            box-shadow: inset 0 0 0 1px #eef2f7;
            font-size: 13px;
            line-height: 1.85;
            color: #0f172a;
        }
        .words .k { font-weight: 800; color: #3730a3; }

        /* ملخص الحضور */
        .att-strip { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .att-chip {
            flex: 1 1 0;
            min-width: 30mm;
            padding: 7px 10px;
            border-radius: 12px;
            background: #f8fafc;
            box-shadow: inset 0 0 0 1px #eef2f7;
        }
        .att-chip .k { display: block; font-size: 10px; color: #94a3b8; margin-bottom: 2px; }
        .att-chip .v {
            display: block;
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            direction: ltr;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .att-chip .v small { font-size: 10px; font-weight: 600; color: #64748b; margin-inline-start: 3px; }

        .note-line {
            margin-top: 8px;
            font-size: 11px;
            color: #92400e;
            background: #fffbeb;
            border-radius: 10px;
            padding: 7px 11px;
            box-shadow: inset 0 0 0 1px #fef3c7;
        }

        /* إقرار الاستلام وملاحظات */
        .ack {
            margin-top: 12px;
            padding: 10px 13px;
            border-radius: 12px;
            background: #f8fafc;
            box-shadow: inset 0 0 0 1px #eef2f7;
            font-size: 11.5px;
            line-height: 1.85;
            color: #334155;
        }
        .ack .ack-title { font-size: 11.5px; font-weight: 800; color: #3730a3; margin-bottom: 3px; }
        /* عزل النصوص اللاتينية والأرقام حتى لا يعكسها اتجاه الصفحة */
        .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }

        /* التوقيعات */
        .signs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: auto;
            padding-top: 26px;
        }
        .sign { text-align: center; }
        .sign .line { height: 26px; border-bottom: 1.5px dashed #cbd5e1; margin-bottom: 6px; }
        .sign .role { font-size: 11px; font-weight: 700; color: #475569; }
        .sign .hint { font-size: 9.5px; color: #94a3b8; margin-top: 2px; }

        .doc-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 12px;
            padding-top: 8px;
            border-top: 1px solid #eef2f7;
            font-size: 9.5px;
            color: #94a3b8;
        }
        .doc-foot b { color: #64748b; font-weight: 700; }

        /* علامة مائية للكشف غير المعتمد */
        .watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }
        .watermark span {
            font-size: 104px;
            font-weight: 900;
            color: rgba(148, 163, 184, .10);
            transform: rotate(-28deg);
            letter-spacing: 6px;
            white-space: nowrap;
        }

        .empty {
            max-width: 140mm;
            margin: 45mm auto;
            padding: 26px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            text-align: center;
            color: #64748b;
            font-size: 13px;
        }

        @media print {
            body { background: #fff; font-size: 12px; }
            .toolbar { display: none; }
            .workspace { padding: 0; }
            .sheet {
                width: auto;
                min-height: 277mm;
                margin: 0;
                padding: 0;
                border-radius: 0;
                box-shadow: none;
                overflow: visible;
                page-break-after: always;
                break-after: page;
            }
            .sheet:last-child { page-break-after: auto; break-after: auto; }
        }
    </style>
</head>
<body>
@php
    $company = $run->company;
    $arabicMonths = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];
    $periodStart = $run->period_start;
    $periodEnd = $run->period_end;
    $monthLabel = $arabicMonths[(int) $periodStart->format('n')] . ' ' . $periodStart->format('Y');
    $periodRange = $periodStart->format('Y-m-d') . ' - ' . $periodEnd->format('Y-m-d');

    // لوجو الشركة: نجرّب قرص الرفع المضبوط ثم القرص العام، وإلا لوجو بصمة.
    $logoUrl = asset('images/logo.png');
    if ($company?->logo) {
        foreach (array_unique([(string) config('filament.default_filesystem_disk', 'public'), 'public']) as $logoDisk) {
            try {
                if (! \Illuminate\Support\Facades\Storage::disk($logoDisk)->exists($company->logo)) {
                    continue;
                }

                $logoUrl = $logoDisk === 'public'
                    ? asset('storage/' . ltrim($company->logo, '/'))
                    : \Illuminate\Support\Facades\Storage::disk($logoDisk)->url($company->logo);

                break;
            } catch (\Throwable $exception) {
                continue;
            }
        }
    }

    $money = static function ($value): string {
        $value = (float) ($value ?? 0);

        return abs($value) < 0.005 ? '—' : number_format($value, 2);
    };
    $minutesAsTime = static function ($value): string {
        $minutes = max(0, (int) round((float) ($value ?? 0)));

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    };
    $hoursAsTime = static function ($hours) use ($minutesAsTime): string {
        return $minutesAsTime(((float) ($hours ?? 0)) * 60);
    };
    $statusLabels = [
        \App\Models\PayrollRun::STATUS_DRAFT => 'مسودة - غير معتمد',
        \App\Models\PayrollRun::STATUS_APPROVED => 'معتمد',
        \App\Models\PayrollRun::STATUS_PAID => 'تم الصرف',
    ];
    $statusLabel = $statusLabels[$run->status] ?? \App\Models\PayrollRun::statusLabel($run->status);
    $totalSheets = $items->count();
@endphp

<div class="toolbar">
    <div class="meta">
        <b>{{ $company?->name }}</b> |
        {{ $monthLabel }} |
        <span class="ltr">{{ $periodRange }}</span> |
        كشوف: {{ $totalSheets }} |
        {{ $statusLabel }}
    </div>
    <button type="button" class="primary" onclick="window.print()">حفظ PDF / طباعة</button>
    <button type="button" onclick="window.print()">طباعة</button>
    <button type="button" class="ghost" onclick="window.close()">إغلاق</button>
</div>

<main class="workspace">
    @forelse ($items as $item)
        @php
            $employee = $item->employee;
            $earnings = (float) $item->base_salary + (float) $item->bonus + (float) $item->overtime_pay;
            $deductions = (float) $item->delay_deduction
                + (float) $item->early_leave_deduction
                + (float) $item->absence_deduction
                + (float) $item->insurance_deduction
                + (float) $item->admin_deduction
                + (float) $item->cl_deduction
                + (float) $item->loan_deduction;
            $net = (float) $item->net_salary;

            $serial = sprintf(
                'PS-%s-%s',
                $periodStart->format('Ym'),
                str_pad((string) ($employee?->employee_code ?: $item->employee_id), 4, '0', STR_PAD_LEFT)
            );

            $serviceLabel = '—';
            if ($employee?->hire_date) {
                $service = $employee->hire_date->diff(now());
                $serviceParts = [];
                if ($service->y > 0) {
                    $serviceParts[] = $service->y . ' سنة';
                }
                if ($service->m > 0) {
                    $serviceParts[] = $service->m . ' شهر';
                }
                $serviceLabel = $serviceParts === [] ? 'أقل من شهر' : implode(' و', $serviceParts);
            }

            $shiftName = $employee?->shift?->name ?? '—';
        @endphp

        <section class="sheet" data-serial="{{ $serial }}">
            @if ($run->status === \App\Models\PayrollRun::STATUS_DRAFT)
                <div class="watermark"><span>مسودة</span></div>
            @endif

            <header class="doc-head">
                <div class="brand">
                    <img class="brand-logo" src="{{ $logoUrl }}" alt="" onerror="this.style.display='none'">
                    <div>
                        <div class="brand-name">{{ $company?->name ?? '-' }}</div>
                        @if ($company?->address)
                            <div class="brand-line">{{ $company->address }}</div>
                        @endif
                        <div class="brand-line">
                            @if ($company?->phone) ت: {{ $company->phone }} @endif
                            @if ($company?->phone && $company?->email) · @endif
                            @if ($company?->email) {{ $company->email }} @endif
                        </div>
                    </div>
                </div>
                <div class="doc-title">
                    <div class="doc-title-main">كشف مفردات راتب</div>
                    <div class="doc-title-sub">PAYSLIP</div>
                    <div class="doc-period">{{ $monthLabel }} · <span class="ltr">{{ $periodStart->format('Y-m-d') }}</span> إلى <span class="ltr">{{ $periodEnd->format('Y-m-d') }}</span></div>
                </div>
            </header>

            <div class="doc-meta">
                <div class="item">رقم المستند <b><span class="ltr">{{ $serial }}</span></b></div>
                <div class="sep"></div>
                <div class="item">تاريخ الإصدار <b><span class="ltr">{{ now()->format('Y-m-d') }}</span></b></div>
                <div class="sep"></div>
                <div class="item">حالة الكشف</div>
                <span class="chip {{ $run->status }}">{{ $statusLabel }}</span>
                <div class="spacer"></div>
                <div class="item">صفحة <b>{{ $loop->iteration }}</b> من <b>{{ $totalSheets }}</b></div>
            </div>

            <div class="block">
                <div class="block-head">بيانات الموظف</div>
                <div class="emp-grid">
                    <div class="emp-cell span-2">
                        <span class="k">اسم الموظف</span>
                        <span class="v">{{ $employee?->name ?? '-' }}</span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">كود الموظف</span>
                        <span class="v">{{ $employee?->employee_code ?: '—' }}</span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">كود البصمة</span>
                        <span class="v">{{ $employee?->biometric_code ?: '—' }}</span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">القسم</span>
                        <span class="v">{{ $employee?->department?->name ?? '—' }}</span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">الوردية</span>
                        <span class="v">{{ $shiftName }}</span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">تاريخ التعيين</span>
                        <span class="v"><span class="ltr">{{ $employee?->hire_date?->format('Y-m-d') ?? '—' }}</span></span>
                    </div>
                    <div class="emp-cell">
                        <span class="k">مدة الخدمة</span>
                        <span class="v">{{ $serviceLabel }}</span>
                    </div>
                </div>
            </div>

            <div class="money-grid">
                <div class="money-table earn">
                    <table>
                        <caption>الاستحقاقات</caption>
                        <thead>
                            <tr>
                                <th>البيان</th>
                                <th>التفاصيل</th>
                                <th class="num">المبلغ (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>الراتب الأساسي</td>
                                <td class="detail">شهري</td>
                                <td class="num {{ (float) $item->base_salary == 0.0 ? 'zero' : '' }}">{{ $money($item->base_salary) }}</td>
                            </tr>
                            <tr>
                                <td>أجر ساعات إضافية</td>
                                <td class="detail">{{ $hoursAsTime($item->overtime_hours) }} ساعة</td>
                                <td class="num {{ (float) $item->overtime_pay == 0.0 ? 'zero' : '' }}">{{ $money($item->overtime_pay) }}</td>
                            </tr>
                            <tr>
                                <td>مكافأة شهرية</td>
                                <td class="detail">شهرية</td>
                                <td class="num {{ (float) $item->bonus == 0.0 ? 'zero' : '' }}">{{ $money($item->bonus) }}</td>
                            </tr>
                            <tr class="total">
                                <td colspan="2">إجمالي الاستحقاقات</td>
                                <td class="num">{{ number_format($earnings, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="money-table deduct">
                    <table>
                        <caption>الخصومات</caption>
                        <thead>
                            <tr>
                                <th>البيان</th>
                                <th>التفاصيل</th>
                                <th class="num">المبلغ (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>خصم التأخير</td>
                                <td class="detail">{{ $minutesAsTime($item->delay_minutes) }}</td>
                                <td class="num {{ (float) $item->delay_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->delay_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>خصم الخروج المبكر</td>
                                <td class="detail">{{ $minutesAsTime($item->early_leave_minutes) }}</td>
                                <td class="num {{ (float) $item->early_leave_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->early_leave_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>خصم الغياب</td>
                                <td class="detail">{{ (int) $item->absence_days }} يوم</td>
                                <td class="num {{ (float) $item->absence_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->absence_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>التأمينات الاجتماعية</td>
                                <td class="detail">شهري</td>
                                <td class="num {{ (float) $item->insurance_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->insurance_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>خصم إداري</td>
                                <td class="detail">شهري</td>
                                <td class="num {{ (float) $item->admin_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->admin_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>خصم إجازات CL</td>
                                <td class="detail">شهري</td>
                                <td class="num {{ (float) $item->cl_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->cl_deduction) }}</td>
                            </tr>
                            <tr>
                                <td>قسط سلفة</td>
                                <td class="detail">استقطاع الشهر</td>
                                <td class="num {{ (float) $item->loan_deduction == 0.0 ? 'zero' : '' }}">{{ $money($item->loan_deduction) }}</td>
                            </tr>
                            <tr class="total">
                                <td colspan="2">إجمالي الخصومات</td>
                                <td class="num">{{ number_format($deductions, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="net-box">
                <div class="label">
                    صافي المستحق للصرف
                    <small>الإجمالي {{ number_format($earnings, 2) }} - الخصومات {{ number_format($deductions, 2) }}</small>
                </div>
                <div class="value">{{ number_format($net, 2) }}<small>ج.م</small></div>
            </div>

            <div class="words">
                <span class="k">فقط:</span>
                {{ \App\Support\Tafqeet::egp($net) }}
            </div>

            <div class="att-strip">
                <div class="att-chip">
                    <span class="k">أيام الغياب</span>
                    <span class="v">{{ (int) $item->absence_days }} <small>يوم</small></span>
                </div>
                <div class="att-chip">
                    <span class="k">دقائق التأخير</span>
                    <span class="v">{{ $minutesAsTime($item->delay_minutes) }}</span>
                </div>
                <div class="att-chip">
                    <span class="k">دقائق الخروج المبكر</span>
                    <span class="v">{{ $minutesAsTime($item->early_leave_minutes) }}</span>
                </div>
                <div class="att-chip">
                    <span class="k">ساعات إضافية معتمدة</span>
                    <span class="v">{{ $hoursAsTime($item->overtime_hours) }}</span>
                </div>
            </div>

            @if ((float) ($item->paid_bonus_total ?? 0) > 0)
                <div class="note-line">
                    مكافأة مصروفة خلال الشهر: {{ number_format((float) $item->paid_bonus_total, 2) }} ج.م — صُرفت منفصلة ولم تُضف إلى صافي هذا الكشف.
                </div>
            @endif

            <div class="ack">
                <div class="ack-title">إقرار الاستلام</div>
                أقر أنا / {{ $employee?->name ?? '-' }} باستلامي صافي المستحق الموضح بهذا الكشف عن الفترة
                <span class="ltr">{{ $periodStart->format('Y-m-d') }}</span> إلى <span class="ltr">{{ $periodEnd->format('Y-m-d') }}</span>، وأوافق على مفرداته الواردة به،
                ولا يحق لي المطالبة بأي مبالغ أخرى عن هذه الفترة إلا بمستند معتمد من الإدارة.
            </div>



            <div class="signs">
                <div class="sign">
                    <div class="line"></div>
                    <div class="role">توقيع الموظف</div>
                    <div class="hint">باستلامي المبلغ المذكور أعلاه</div>
                </div>
                <div class="sign">
                    <div class="line"></div>
                    <div class="role">مدير الموارد البشرية</div>
                    <div class="hint">المراجعة والاعتماد</div>
                </div>
                <div class="sign">
                    <div class="line"></div>
                    <div class="role">الختم</div>
                    <div class="hint">{{ $company?->name ?? '' }}</div>
                </div>
            </div>

            <footer class="doc-foot">
                <div>صادر إلكترونيًا من نظام <b>بصمة</b> لإدارة الحضور والمرتبات</div>
                <div>المستند <b><span class="ltr">{{ $serial }}</span></b> · <span class="ltr">{{ now()->format('Y-m-d H:i') }}</span></div>
            </footer>
        </section>
    @empty
        <div class="empty">
            لا توجد بيانات مطابقة للفلاتر الحالية. اختر فترة أخرى أو أعد حساب الكشف.
        </div>
    @endforelse
</main>

<script>
    window.addEventListener('load', () => {
        const mode = @json($mode);

        if (mode === 'pdf' || mode === 'print') {
            setTimeout(() => window.print(), 350);
        }
    });
</script>
</body>
</html>
