<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>حسابات الموظفين — {{ $companyName }}</title>
    <style>
        /*
         * خط عربي محلي إن وُجد: ضع Cairo-Regular.woff2 و Cairo-Bold.woff2 في public/fonts
         * وسيُستخدم تلقائياً. لو الملفات غير موجودة يرجع للخطوط الموجودة على الجهاز.
         * لا يوجد أي اعتماد على CDN.
         */
        @font-face {
            font-family: 'Cairo Local';
            src: url('/fonts/Cairo-Regular.woff2') format('woff2');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: 'Cairo Local';
            src: url('/fonts/Cairo-Bold.woff2') format('woff2');
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }

        @page {
            size: A4 portrait;
            margin: 12mm 12mm 16mm;

            /* كروم تتجاهل صناديق الهامش، لكن محركات الطباعة التي تدعمها ستطبع الترقيم */
            @bottom-center {
                content: "صفحة " counter(page) " من " counter(pages);
                font-family: 'Cairo Local', 'Segoe UI', Tahoma, Arial, sans-serif;
                font-size: 8pt;
                color: #64748b;
            }
        }

        * { box-sizing: border-box; }

        html, body { margin: 0; padding: 0; }

        body {
            background: #f4f5f9;
            color: #0f172a;
            font-family: 'Cairo Local', 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }

        .num { font-variant-numeric: tabular-nums; font-feature-settings: "tnum" 1; }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 16px;
        }
        .toolbar-inner {
            max-width: 186mm;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .toolbar-title { font-weight: 700; font-size: 10pt; }
        .toolbar-actions { display: flex; align-items: center; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 16px;
            border: 0;
            border-radius: 10px;
            background: #4f46e5;
            color: #fff;
            font-family: inherit;
            font-size: 9.5pt;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { background: #4338ca; }
        .btn-ghost { background: #fff; color: #374151; border: 1px solid #cbd5e1; }
        .btn-ghost:hover { background: #f8fafc; }

        .doc {
            position: relative;
            max-width: 186mm;
            margin: 14px auto 30px;
            padding: 0 8mm 10mm;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(15, 23, 42, .10);
            overflow: hidden;
        }

        .doc-strip {
            height: 4px;
            margin: 0 -8mm;
            background: linear-gradient(90deg, #4f46e5 0%, #6366f1 60%, #818cf8 100%);
        }

        .doc-head { padding: 6mm 0 0; }

        .head-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8mm;
            flex-wrap: wrap;
        }

        .brand { display: flex; align-items: center; gap: 3mm; }
        .brand-mark {
            position: relative;
            width: 12mm;
            height: 12mm;
            border-radius: 3mm;
            background: #4f46e5;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex: 0 0 auto;
        }
        .brand-mark img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            padding: 1.2mm;
            object-fit: contain;
            background: #fff;
        }
        .brand-letter { color: #fff; font-weight: 700; font-size: 16pt; line-height: 1; }
        .brand-name { display: block; font-size: 15pt; font-weight: 700; color: #312e81; line-height: 1.2; }
        .brand-tag { display: block; font-size: 8pt; color: #64748b; }

        .head-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 2mm 7mm;
            margin: 0;
            padding: 0;
            text-align: start;
        }
        .meta { min-width: 0; }
        .meta dt { font-size: 7.5pt; color: #64748b; margin: 0 0 .6mm; }
        .meta dd { margin: 0; font-size: 9.5pt; font-weight: 700; color: #0f172a; }

        .doc-title {
            margin: 5mm 0 0;
            padding: 0 0 3mm;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14pt;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -.01em;
        }

        .block { margin: 6mm 0 0; }

        .block-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 4mm;
            margin: 0 0 3mm;
            padding-bottom: 1.5mm;
            border-bottom: 2px solid #e0e7ff;
        }
        .block-title {
            position: relative;
            margin: 0;
            padding-inline-start: 4mm;
            font-size: 11pt;
            font-weight: 700;
            color: #312e81;
        }
        .block-title::before {
            content: "";
            position: absolute;
            inset-inline-start: 0;
            top: .35em;
            width: 1.4mm;
            height: 1.1em;
            border-radius: 1mm;
            background: #4f46e5;
        }
        .block-note { font-size: 8pt; color: #64748b; font-weight: 400; }
        .block-sub { margin: 0 0 2.5mm; font-size: 8.5pt; color: #475569; }

        .tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .tbl thead th {
            background: #4f46e5;
            color: #fff;
            font-size: 8.5pt;
            font-weight: 700;
            text-align: start;
            padding: 3mm 3mm;
            white-space: nowrap;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .tbl thead th + th { border-inline-start: 1px solid rgba(255, 255, 255, .22); }
        .tbl tbody td {
            padding: 2.4mm 3mm;
            text-align: start;
            vertical-align: middle;
            color: #0f172a;
            border-bottom: 1px solid #eef2f7;
        }
        .tbl tbody tr:last-child td { border-bottom: 0; }
        .tbl tbody tr:nth-child(even) td {
            background: #f8fafc;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .tbl .cell-name { font-weight: 600; }
        .tbl .cell-code { color: #334155; }

        .mono {
            font-family: ui-monospace, "SFMono-Regular", "Cascadia Mono", Menlo, Consolas, monospace;
            font-weight: 700;
            font-size: 10pt;
            letter-spacing: .09em;
            font-variant-numeric: tabular-nums;
        }

        .pill {
            display: inline-block;
            padding: .5mm 2.4mm;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            font-size: 8pt;
            font-weight: 700;
            color: #1f2937;
            background: #fff;
            white-space: nowrap;
        }
        .pill-ok { border-color: #99f6e4; background: #f0fdfa; color: #0f766e; }
        .pill-off { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }
        .pill-warn { border-color: #fde68a; background: #fffbeb; color: #92400e; }

        .empty {
            margin: 0;
            padding: 5mm 4mm;
            border: 1px dashed #cbd5e1;
            border-radius: 2mm;
            color: #64748b;
            font-size: 9pt;
            text-align: center;
        }
        .note { margin: 2.5mm 0 0; font-size: 8pt; color: #64748b; }

        .doc-foot {
            margin-top: 8mm;
            padding-top: 2.5mm;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            gap: 4mm;
            font-size: 8pt;
            color: #64748b;
        }

        .page-foot { display: none; }

        @media print {
            html, body { background: #fff !important; }

            .toolbar, .no-print { display: none !important; }

            .doc {
                max-width: none;
                margin: 0;
                padding: 0 0 6mm;
                border-radius: 0;
                box-shadow: none;
                overflow: visible;
            }
            .doc-strip { margin: 0; }

            .tbl { font-size: 9pt; }
            .tbl thead { display: table-header-group; }
            .tbl tr { break-inside: avoid; page-break-inside: avoid; }
            .tbl tbody td { padding: 2.2mm 3mm; }
            .mono { font-size: 9.5pt; }

            a { color: inherit; text-decoration: none; }

            .doc-foot { display: none; }

            .page-foot {
                display: flex;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                justify-content: space-between;
                gap: 4mm;
                padding-top: 2mm;
                border-top: 1px solid #e2e8f0;
                font-size: 7.5pt;
                color: #64748b;
                background: #fff;
            }
            .page-foot .foot-brand { font-weight: 700; color: #312e81; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-inner">
            <div class="toolbar-title">حسابات الموظفين — {{ $companyName }}</div>
            <div class="toolbar-actions">
                <button type="button" class="btn" onclick="window.print()">طباعة / حفظ PDF</button>
                <a class="btn btn-ghost" href="{{ url('/admin/employee-accounts') }}">رجوع للصفحة</a>
            </div>
        </div>
    </div>

    <div class="doc">
        <div class="doc-strip"></div>

        <header class="doc-head">
            <div class="head-row">
                <div class="brand">
                    <span class="brand-mark">
                        <img src="{{ asset('images/logo.png') }}" alt="" onerror="this.style.display='none'">
                        <span class="brand-letter">ب</span>
                    </span>
                    <span class="brand-text">
                        <span class="brand-name">بصمة</span>
                        <span class="brand-tag">نظام إدارة الحضور والانصراف</span>
                    </span>
                </div>

                <dl class="head-meta">
                    <div class="meta">
                        <dt>الشركة</dt>
                        <dd>{{ $companyName }}</dd>
                    </div>
                    <div class="meta">
                        <dt>تاريخ الطباعة</dt>
                        <dd class="num">{{ $printedAt }}</dd>
                    </div>
                    <div class="meta">
                        <dt>عدد الحسابات</dt>
                        <dd class="num">{{ count($accounts) }}</dd>
                    </div>
                </dl>
            </div>

            <h1 class="doc-title">بيانات حسابات الموظفين</h1>
        </header>

        @if (count($credentials))
            <section class="block">
                <div class="block-head">
                    <h2 class="block-title">بيانات الدخول الجديدة</h2>
                    <span class="block-note">تظهر مرة واحدة — {{ $credentialsAt ?? $printedAt }}</span>
                </div>

                <p class="block-sub">
                    سلّم كل موظف بياناته، ويجب تغيير كلمة المرور عند أول دخول.
                </p>

                <table class="tbl">
                    <thead>
                        <tr>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>اسم الدخول</th>
                            <th>كلمة المرور</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($credentials as $row)
                            <tr>
                                <td class="cell-name">{{ $row['name'] ?? '—' }}</td>
                                <td class="cell-code num">{{ $row['employee_code'] ?? '—' }}</td>
                                <td class="mono">{{ $row['username'] ?? '—' }}</td>
                                <td class="mono">{{ $row['password'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <p class="note">
                    كلمات المرور لا تُحفظ كنص في النظام، لذلك تظهر في هذه النسخة فقط.
                    لو ضاعت، اعمل كلمة مرور جديدة من صفحة حسابات الموظفين.
                </p>
            </section>
        @endif

        <section class="block">
            <div class="block-head">
                <h2 class="block-title">الحسابات</h2>
                <span class="block-note num">{{ count($accounts) }} حساب</span>
            </div>

            @if (count($accounts) === 0)
                <p class="empty">لا توجد حسابات لهذه الشركة بعد.</p>
            @else
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>اسم الدخول</th>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>الحالة</th>
                            <th>جهاز الموبايل</th>
                            <th>آخر دخول</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td class="mono">{{ $account->username }}</td>
                                <td class="cell-name">{{ $account->employee?->name ?? '—' }}</td>
                                <td class="cell-code num">{{ $account->employee?->employee_code ?? '—' }}</td>
                                <td>
                                    <span class="pill {{ $account->is_active ? 'pill-ok' : 'pill-off' }}">
                                        {{ $account->is_active ? 'نشط' : 'موقوف' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="pill {{ $account->hasPendingDevice() ? 'pill-warn' : ($account->isDeviceBound() ? 'pill-ok' : '') }}">
                                        {{ $account->deviceStateLabel() }}
                                    </span>
                                </td>
                                <td class="num">{{ $account->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <footer class="doc-foot">
            <span>بوابة الموظف: {{ $portalUrl }}</span>
            <span>بصمة لإدارة الحضور والانصراف</span>
        </footer>
    </div>

    <div class="page-foot" aria-hidden="true">
        <span class="foot-brand">بصمة — {{ $companyName }}</span>
        <span class="foot-meta num">{{ $printedAt }}</span>
    </div>
</body>
</html>
