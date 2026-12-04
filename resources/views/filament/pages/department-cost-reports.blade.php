<x-filament-panels::page>
    @php
        $rows = $this->rows();
        $summary = $this->summary();
    @endphp

    <style>
        .report-wrap { direction:rtl; color:#0f172a; font-feature-settings:'tnum'; }
        .report-wrap .fi-sc-section, .report-wrap .fi-section { border:0 !important; border-radius:18px !important; background:#fff !important; box-shadow:0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 #818cf8 !important; overflow:hidden; }
        .report-wrap .fi-input-wrp, .report-wrap .fi-select-input, .report-wrap input[type=text], .report-wrap input[type=date] { border-radius:12px !important; background:#f8fafc; }
        .report-wrap .fi-input-wrp:focus-within { box-shadow:0 0 0 3px rgba(129,140,248,.25) !important; }
        .report-wrap .fi-btn { border-radius:12px !important; font-weight:600; transition:background .15s, box-shadow .15s; }

        /* Buttons: one identity (indigo), soft variants for secondary actions. */
        .report-wrap .rb-primary { background:#6366f1 !important; color:#fff !important; box-shadow:0 4px 12px rgba(99,102,241,.28) !important; }
        .report-wrap .rb-primary:hover { background:#4f46e5 !important; }
        .report-wrap .rb-soft { background:#c7d2fe !important; color:#312e81 !important; border:1px solid #a5b4fc !important; box-shadow:none !important; }
        .report-wrap .rb-soft:hover { background:#a5b4fc !important; }
        .report-wrap .rb-ghost { background:#fff !important; color:#475569 !important; box-shadow:inset 0 0 0 1px #e2e8f0 !important; }
        .report-wrap .rb-ghost:hover { background:#f8fafc !important; }
        .report-wrap .rb-green { background:#ecfdf5 !important; color:#047857 !important; box-shadow:inset 0 0 0 1px #a7f3d0 !important; }
        .report-wrap .rb-green:hover { background:#d1fae5 !important; }
        .report-actions { display:flex; gap:10px; flex-wrap:wrap; }
        .report-chip { display:inline-flex; align-items:center; margin-top:14px; padding:6px 14px; border-radius:999px; background:#eef2ff; color:#4f46e5; font-size:13px; font-weight:700; }
        .report-loading { margin-top: 10px; display: block; width: 100%; box-sizing: border-box; }
        .report-loading .bar { display: block; width: 100%; height: 4px; border-radius: 999px; background: #eef2ff; overflow: hidden; position: relative; }
        .report-loading .bar::after { content: ''; position: absolute; top: 0; bottom: 0; width: 35%; border-radius: 999px; background: #6366f1; animation: report-load-slide 1.1s ease-in-out infinite; }
        @keyframes report-load-slide { 0% { inset-inline-start: -35%; } 100% { inset-inline-start: 100%; } }
        .report-loading .txt { margin-top: 6px; font-size: 12px; color: #64748b; }
        .report-summary { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; margin-top:16px; }
        .report-card { position:relative; border:0; border-radius:18px; background:#fff; padding:16px 16px 14px; color:#0f172a; box-shadow:0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 var(--c, #818cf8); transition:transform .15s ease, box-shadow .15s ease; }
        .report-card:hover { transform:translateY(-2px); box-shadow:0 2px 6px rgba(15,23,42,.07), 0 10px 24px rgba(15,23,42,.07), inset 0 4px 0 var(--c, #818cf8); }
        .report-card .label { color:#64748b; font-size:12px; margin-bottom:6px; }
        .report-card .value { color:#1e293b; font-size:22px; font-weight:800; direction:ltr; text-align:right; font-variant-numeric:tabular-nums; }
        .c-indigo { --c:#818cf8; } .c-blue { --c:#72a9c8; } .c-green { --c:#6bbf9a; } .c-amber { --c:#e3b56e; }
        .c-red { --c:#e49a9a; } .c-violet { --c:#a99bd6; } .c-teal { --c:#6fc0c0; }
        .report-card.good .value { color:#2f855a; } .report-card.bad .value { color:#c05656; } .report-card.warn .value { color:#b7791f; }
        .report-table-box { margin-top:18px; overflow:auto; background:#fff; border:0; border-radius:18px; color:#0f172a; max-height:70vh; box-shadow:0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 var(--c, #72a9c8); }
        .report-table { width:100%; min-width:1320px; border-collapse:separate; border-spacing:0; font-size:13px; }
        .report-table th, .report-table td { padding:12px 12px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; vertical-align:middle; }
        .report-table thead th { position:sticky; top:0; z-index:2; background:#eef6fa; color:#334155; font-weight:700; border-bottom:1px solid #e2e8f0; }
        .report-table td { color:#1e293b; background:#fff; }
        .report-table tbody tr:nth-child(even) td { background:#fafbfd; }
        .report-table tbody tr:hover td { background:#f1f5f9; }
        .report-table tbody tr:last-child td { border-bottom:0; }
        .num { text-align:center !important; direction:ltr; font-variant-numeric:tabular-nums; }
        .state { display:inline-flex; border-radius:999px; padding:4px 11px; font-size:12px; font-weight:700; }
        .state.active { background:#edf8f2; color:#2f855a; }
        .state.inactive { background:#fbeeee; color:#c05656; }
        @media print { .fi-page-header, .fi-page-sub-navigation, form button, .report-actions, .report-loading { display:none !important; } .report-table-box { max-height:none; box-shadow:none; } }
        @media (max-width: 900px) { .report-summary { grid-template-columns:1fr 1fr; } }
        @media (max-width: 640px) { .report-summary { grid-template-columns:1fr; } .report-actions .fi-btn { width:100%; justify-content:center; } .report-card .value { font-size:20px; } }
    </style>

    <div class="report-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div class="report-actions">
                <x-filament::button type="submit" class="rb-primary" icon="heroicon-m-funnel">عرض التقرير</x-filament::button>
                @if ($this->canRecalculate())
                    <x-filament::button type="button" class="rb-soft" icon="heroicon-m-arrow-path" wire:click="recalculateReport">إعادة الحساب</x-filament::button>
                @endif
                @if ($run)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" class="rb-ghost" icon="heroicon-m-printer">طباعة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" class="rb-ghost" icon="heroicon-m-document-text">حفظ PDF</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" class="rb-ghost" icon="heroicon-m-photo">حفظ صورة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" class="rb-green" icon="heroicon-m-arrow-down-tray">Excel</x-filament::button>
                @endif
            </div>
        </form>

        <div class="report-loading" wire:loading.block wire:target="loadReport, recalculateReport">
            <div class="bar"></div>
            <div class="txt">جاري تحميل التقرير...</div>
        </div>

        @if ($run)
            <div class="report-chip">الفترة: {{ $run->period_start->format('Y-m-d') }} إلى {{ $run->period_end->format('Y-m-d') }}</div>

            <div class="report-summary">
                <div class="report-card c-indigo">
                    <div class="label">عدد الأقسام</div>
                    <div class="value">{{ $summary['departments_count'] }}</div>
                </div>
                <div class="report-card c-blue">
                    <div class="label">عدد الموظفين</div>
                    <div class="value">{{ $summary['employees_count'] }}</div>
                </div>
                <div class="report-card good c-green">
                    <div class="label">إجمالي الصافي</div>
                    <div class="value">{{ number_format($summary['net_total'], 2) }} EGP</div>
                </div>
                <div class="report-card bad c-red">
                    <div class="label">إجمالي الخصومات</div>
                    <div class="value">{{ number_format($summary['deductions_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-summary">
                <div class="report-card c-indigo">
                    <div class="label">إجمالي الأساسي</div>
                    <div class="value">{{ number_format($summary['base_total'], 2) }} EGP</div>
                </div>
                <div class="report-card c-violet">
                    <div class="label">إجمالي الإضافي</div>
                    <div class="value">{{ number_format($summary['overtime_total'], 2) }} EGP</div>
                </div>
                <div class="report-card c-teal">
                    <div class="label">إجمالي المكافآت</div>
                    <div class="value">{{ number_format($summary['bonus_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-table-box" style="--c:#72a9c8;">
                <table class="report-table">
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
                        @forelse ($rows as $row)
                            <tr>
                                <td style="font-weight:700;">{{ $row['department_name'] }}</td>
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
                                <td class="num" style="font-weight:800; color:#4a7fa3;">{{ number_format($row['net_total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" style="text-align:center; padding:22px; color:#94a3b8;">لا توجد بيانات للفترة الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>

