<x-filament-panels::page>
    <style>
        .ea-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.25rem; background: #fff; border: 0; border-top: 4px solid #6366f1; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); }
        .ea-title { font-weight: 700; color: #0f172a; }
        .ea-sub { margin: .35rem 0 0; color: #64748b; font-size: .85rem; max-width: 46rem; }
        .ea-form { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
        .ea-form > .fi-btn { height: 44px; border-radius: 10px; }

        .ea-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            height: 44px;
            min-width: 210px;
            padding: 0 14px 0 40px;
            font-family: inherit;
            font-size: .88rem;
            font-weight: 600;
            color: #0f172a;
            background-color: #fff;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%234f46e5' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 14px center;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            cursor: pointer;
            transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
        }
        .ea-select:hover { border-color: #a5b4fc; background-color: #f8fafc; }
        .ea-select:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99, 102, 241, .18); }
        .ea-select option { font-weight: 400; color: #0f172a; }

        .ea-check {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            height: 44px;
            padding: 0 14px;
            font-size: .82rem;
            font-weight: 600;
            color: #334155;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            cursor: pointer;
            transition: border-color .15s ease, background-color .15s ease, color .15s ease;
            user-select: none;
        }
        .ea-check:hover { border-color: #a5b4fc; background: #f8fafc; }
        .ea-check input { width: 18px; height: 18px; margin: 0; accent-color: #4f46e5; cursor: pointer; }
        .ea-check:has(input:checked) { border-color: #a5b4fc; background: #eef2ff; color: #312e81; }

        .ea-card { margin-top: 1rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .ea-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .9rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .ea-card-title { font-weight: 700; color: #0f172a; }
        .ea-card-sub { color: #64748b; font-size: .8rem; margin-top: .2rem; }
        .ea-table-wrap { overflow-x: auto; }
        .ea-table { width: 100%; min-width: 720px; border-collapse: collapse; font-size: .86rem; }
        .ea-table th { padding: .7rem .9rem; text-align: start; color: #312e81; background: #eef2ff; font-size: .78rem; border-bottom: 1px solid #e2e8f0; }
        .ea-table td { padding: .7rem .9rem; border-top: 1px solid #f1f5f9; color: #0f172a; vertical-align: middle; }
        .ea-table tr:nth-child(even) td { background: #fafafa; }
        .ea-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; letter-spacing: .02em; }
        .ea-badge { display: inline-block; padding: .1rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; white-space: nowrap; }
        .ea-badge.ok { background: #ecfdf5; color: #0f766e; }
        .ea-badge.warn { background: #fffbeb; color: #b45309; }
        .ea-badge.muted { background: #f1f5f9; color: #64748b; }
        .ea-badge.danger { background: #fef2f2; color: #b91c1c; }
        .ea-actions { display: flex; flex-wrap: wrap; gap: .35rem; }
        .ea-btn { padding: .3rem .65rem; font-family: inherit; font-size: .76rem; font-weight: 700; color: #312e81; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px; cursor: pointer; }
        .ea-btn:hover { background: #e0e7ff; }
        .ea-btn.soft { color: #374151; background: #fff; border-color: #e2e8f0; }
        .ea-btn.warn { color: #b45309; background: #fffbeb; border-color: #fde68a; }
        .ea-empty { padding: 1.2rem 1rem; color: #64748b; font-size: .88rem; }

        .ea-print-hint { display: inline-block; padding: .3rem .65rem; font-size: .76rem; font-weight: 700; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; }

        .ea-print-head { display: none; }
        .ea-print-section { display: none; }

        @media (max-width: 640px) {
            .ea-form { width: 100%; }
            .ea-select { width: 100%; min-width: 0; }
            .ea-check { width: 100%; }
            .ea-form > .fi-btn, .ea-form > button { width: 100%; }
        }

        @media print {
            @page { size: A4 portrait; margin: 12mm; }

            html, body {
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #fff !important;
            }

            /* Filament chrome: display:none so no box is left behind */
            .fi-sidebar, .fi-sidebar-nav, .fi-sidebar-close-overlay, .fi-sidebar-close-btn,
            .fi-layout-sidebar-toggle-btn-ctn, .fi-layout-sidebar-toggle-btn,
            .fi-topbar, .fi-topbar-ctn, .fi-topbar-open-sidebar-btn, .fi-topbar-open-btn,
            .fi-header, .fi-page-header, .fi-page-header-main-ctn, .fi-breadcrumbs,
            .fi-avatar, .fi-user-menu, .fi-modal, .fi-no, .fi-notifications,
            .fi-ta-header-toolbar, .fi-ta-actions,
            nav, aside, header { display: none !important; }

            /*
             * Filament keeps the whole content column transparent until Alpine reveals it:
             * .fi-body-has-sidebar-collapsible-on-desktop .fi-main-ctn { opacity: 0 }
             * If that reveal is not in effect when the page is printed, the sheet comes out
             * with the layout in place and no ink at all. Force it back to a plain, static,
             * unclipped block so printing never depends on a runtime style.
             */
            .fi-body, .fi-layout, .fi-main-ctn, .fi-main, .fi-page, .fi-page-content {
                display: block !important;
                position: static !important;
                float: none !important;
                width: auto !important;
                max-width: none !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                margin: 0 !important;
                padding: 0 !important;
                gap: 0 !important;
                border: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
                transform: none !important;
                filter: none !important;
                transition: none !important;
                opacity: 1 !important;
                visibility: visible !important;
                break-before: auto !important;
                page-break-before: auto !important;
                break-after: auto !important;
                page-break-after: auto !important;
                break-inside: auto !important;
                page-break-inside: auto !important;
            }

            [style*="opacity: 0"], [style*="opacity:0"] { opacity: 1 !important; }

            .no-print, .ea-head, .ea-card-head, #ea-copy-source { display: none !important; }

            .ea-print-head { display: block !important; margin: 0 0 5mm; padding-bottom: 3mm; border-bottom: 2px solid #4f46e5; }
            .ea-print-brand { font-size: 15pt; font-weight: 700; color: #312e81; }
            .ea-print-title { font-size: 11pt; font-weight: 700; color: #0f172a; margin-top: 1mm; }
            .ea-print-sub { font-size: 9pt; color: #475569; margin-top: 1mm; }

            .ea-print-section { display: block !important; font-size: 10pt; font-weight: 700; color: #312e81; margin: 0 0 2mm; padding-bottom: 1mm; border-bottom: 1px solid #c7d2fe; }

            .ea-card {
                margin: 0 0 6mm !important;
                border: 1px solid #cbd5e1 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
                break-inside: auto;
                page-break-inside: auto;
            }
            .ea-table-wrap { overflow: visible !important; }

            .ea-table { width: 100% !important; min-width: 0 !important; border-collapse: collapse !important; font-size: 9.5pt !important; table-layout: auto; }
            .ea-table thead { display: table-header-group !important; }
            .ea-table tr { break-inside: avoid !important; page-break-inside: avoid !important; }
            .ea-table th, .ea-table td {
                border: 1px solid #94a3b8 !important;
                padding: 4px 6px !important;
                background: #fff !important;
                color: #0f172a !important;
                font-size: 9.5pt !important;
                vertical-align: middle !important;
            }
            .ea-table th {
                background: #eef2ff !important;
                color: #312e81 !important;
                font-size: 9pt !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .ea-table tr:nth-child(even) td {
                background: #fafafa !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .ea-code { letter-spacing: .06em; font-size: 10pt !important; }
            .ea-badge { border: 1px solid #cbd5e1 !important; padding: 0 .4rem !important; font-size: 8.5pt !important; }
            .ea-empty { padding: 6px 0 !important; }
        }
    </style>

    <div class="ea-print-head">
        <div class="ea-print-brand">بصمة</div>
        <div class="ea-print-title">بيانات دخول الموظفين</div>
        <div class="ea-print-sub">{{ $selectedCompanyName }} — {{ $printDate }}</div>
    </div>

    <div class="ea-head no-print">
        <div>
            <div class="ea-title">توليد الحسابات</div>
            <p class="ea-sub">
                اسم الدخول يتولّد من كود الموظف. اضغط «توليد الحسابات» لإنشاء حساب لكل موظف نشط ليس لديه حساب.
                كلمات المرور تُعرض مرة واحدة فقط، اطبعها أو انسخها قبل مغادرة الصفحة.
            </p>
        </div>

        <div class="ea-form">
            <select class="ea-select" wire:model.live="companyId" aria-label="الشركة">
                <option value="">كل الشركات</option>
                @foreach ($companies as $companyId => $companyName)
                    <option value="{{ $companyId }}">{{ $companyName }}</option>
                @endforeach
            </select>

            <label class="ea-check">
                <input type="checkbox" wire:model="forceChange">
                <span>إجبار تغيير كلمة المرور عند أول دخول</span>
            </label>

            <x-filament::button wire:click="generate" icon="heroicon-m-user-plus">
                توليد الحسابات
            </x-filament::button>
        </div>
    </div>

    @if (count($generated))
        <div class="ea-card">
            <div class="ea-card-head no-print">
                <div>
                    <div class="ea-card-title">بيانات الدخول الجديدة (تظهر مرة واحدة)</div>
                    <div class="ea-card-sub">{{ $generatedFor }} — {{ $generatedAt }}</div>
                </div>
                <div class="ea-actions">
                    @if ($printUrl !== '')
                        <a class="ea-btn" href="{{ $printUrl }}" target="_blank" rel="noopener">طباعة / PDF</a>
                    @else
                        <span class="ea-print-hint">اختر الشركة الأول علشان تطبع</span>
                    @endif
                    <button type="button" class="ea-btn soft" id="ea-copy">نسخ الكل</button>
                </div>
            </div>

            <div class="ea-print-section">بيانات الدخول (تظهر مرة واحدة)</div>

            <div class="ea-table-wrap">
                <table class="ea-table">
                    <thead>
                        <tr>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>اسم الدخول</th>
                            <th>كلمة المرور</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($generated as $row)
                            <tr>
                                <td>{{ $row['name'] ?? '—' }}</td>
                                <td>{{ $row['employee_code'] ?? '—' }}</td>
                                <td class="ea-code">{{ $row['username'] ?? '—' }}</td>
                                <td class="ea-code">{{ $row['password'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <textarea id="ea-copy-source" style="position:absolute; right:-9999px; top:auto;" readonly>
@foreach ($generated as $row){{ $row['employee_code'] ?? '' }} | {{ $row['name'] ?? '' }} | {{ $row['username'] ?? '' }} | {{ $row['password'] ?? '' }}
@endforeach
            </textarea>
        </div>
    @endif

    <div class="ea-card">
        <div class="ea-card-head no-print">
            <div>
                <div class="ea-card-title">الحسابات</div>
                <div class="ea-card-sub">عدد الحسابات: {{ count($accountsList) }}</div>
            </div>
            <div class="ea-actions">
                @if ($printUrl !== '')
                    <a class="ea-btn soft" href="{{ $printUrl }}" target="_blank" rel="noopener">طباعة / PDF</a>
                @else
                    <span class="ea-print-hint">اختر الشركة الأول علشان تطبع</span>
                @endif
            </div>
        </div>

        @if (count($accountsList) === 0)
            <div class="ea-empty">لا توجد حسابات بعد. اختر الشركة ثم اضغط «توليد الحسابات».</div>
        @else
            <div class="ea-print-section">الحسابات — {{ $selectedCompanyName }} — {{ count($accountsList) }} حساب</div>

            <div class="ea-table-wrap">
                <table class="ea-table">
                    <thead>
                        <tr>
                            <th>اسم الدخول</th>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>الشركة</th>
                            <th>الحالة</th>
                            <th>الجهاز</th>
                            <th>آخر دخول</th>
                            <th class="no-print">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accountsList as $account)
                            <tr>
                                <td class="ea-code">{{ $account->username }}</td>
                                <td>{{ $account->employee?->name ?? '—' }}</td>
                                <td>{{ $account->employee?->employee_code ?? '—' }}</td>
                                <td>{{ $account->company?->name ?? '—' }}</td>
                                <td>
                                    <span class="ea-badge {{ $account->is_active ? 'ok' : 'danger' }}">
                                        {{ $account->is_active ? 'نشط' : 'موقوف' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="ea-badge {{ $account->hasPendingDevice() ? 'warn' : ($account->isDeviceBound() ? 'ok' : 'muted') }}">
                                        {{ $account->deviceStateLabel() }}
                                    </span>
                                </td>
                                <td>{{ $account->last_login_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="no-print">
                                    <div class="ea-actions">
                                        <button type="button" class="ea-btn" wire:click="resetPassword({{ $account->id }})">كلمة مرور</button>

                                        @if ($account->hasPendingDevice())
                                            <button type="button" class="ea-btn warn" wire:click="approveDevice({{ $account->id }})">اعتماد الجهاز</button>
                                        @endif

                                        <button type="button" class="ea-btn soft" wire:click="resetDevice({{ $account->id }})">فصل الجهاز</button>
                                        <button type="button" class="ea-btn soft" wire:click="toggleActive({{ $account->id }})">
                                            {{ $account->is_active ? 'إيقاف' : 'تنشيط' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        (function () {
            var button = document.getElementById('ea-copy');
            var source = document.getElementById('ea-copy-source');

            if (!button || !source) { return; }

            button.addEventListener('click', function () {
                var text = source.value.trim();
                var done = function () {
                    button.textContent = 'تم النسخ';
                    window.setTimeout(function () { button.textContent = 'نسخ الكل'; }, 2000);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(function () {
                        source.style.position = 'static';
                        source.select();
                    });
                    return;
                }

                source.style.position = 'static';
                source.select();
            });
        })();
    </script>
</x-filament-panels::page>
