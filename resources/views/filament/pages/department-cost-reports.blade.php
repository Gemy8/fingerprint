<x-filament-panels::page>
    @php
        $rows = $this->rows();
        $summary = $this->summary();
    @endphp

    <style>
        .report-wrap { direction: rtl; color:#0f172a; }
        .report-summary { display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:12px; margin-top:16px; }
        .report-card { border:1px solid #e2e8f0; border-radius:10px; background:#fff; padding:14px; color:#0f172a; }
        .report-card .label { color:#64748b; font-size:12px; margin-bottom:6px; }
        .report-card .value { color:#0f172a; font-size:24px; font-weight:800; }
        .report-card.good .value { color:#166534; }
        .report-card.bad .value { color:#b91c1c; }
        .report-table-box { margin-top:16px; overflow:auto; background:#fff; border:1px solid #e2e8f0; border-radius:10px; color:#0f172a; }
        .report-table { width:100%; min-width:1320px; border-collapse:collapse; font-size:13px; }
        .report-table th, .report-table td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        .report-table th { background:#f8fafc; color:#475569; font-weight:700; }
        .report-table td { color:#111827; }
        .report-table tbody tr:hover { background:#f8fafc; }
        .num { text-align:center !important; direction:ltr; font-variant-numeric:tabular-nums; }
        @media print { .fi-page-header, .fi-page-sub-navigation, form button { display:none !important; } }
        @media (max-width: 900px) { .report-summary { grid-template-columns:1fr 1fr; } }
        @media (max-width: 640px) { .report-summary { grid-template-columns:1fr; } }
    </style>

    <div class="report-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <x-filament::button type="submit" icon="heroicon-m-funnel">عرض التقرير</x-filament::button>
                @if ($this->canRecalculate())
                    <x-filament::button type="button" color="primary" icon="heroicon-m-arrow-path" wire:click="recalculateReport">إعادة الحساب</x-filament::button>
                @endif
                @if ($run)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" color="gray" icon="heroicon-m-printer">طباعة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" color="gray" icon="heroicon-m-document-text">حفظ PDF</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" color="gray" icon="heroicon-m-photo">حفظ صورة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" color="success" icon="heroicon-m-arrow-down-tray">Excel</x-filament::button>
                @endif
            </div>
        </form>

        @if ($run)
            <div class="report-summary">
                <div class="report-card">
                    <div class="label">عدد الأقسام</div>
                    <div class="value">{{ $summary['departments_count'] }}</div>
                </div>
                <div class="report-card">
                    <div class="label">عدد الموظفين</div>
                    <div class="value">{{ $summary['employees_count'] }}</div>
                </div>
                <div class="report-card good">
                    <div class="label">إجمالي الصافي</div>
                    <div class="value">{{ number_format($summary['net_total'], 2) }} EGP</div>
                </div>
                <div class="report-card bad">
                    <div class="label">إجمالي الخصومات</div>
                    <div class="value">{{ number_format($summary['deductions_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-summary">
                <div class="report-card">
                    <div class="label">إجمالي الأساسي</div>
                    <div class="value">{{ number_format($summary['base_total'], 2) }} EGP</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي الإضافي</div>
                    <div class="value">{{ number_format($summary['overtime_total'], 2) }} EGP</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي المكافآت</div>
                    <div class="value">{{ number_format($summary['bonus_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-table-box">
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
                                <td class="num" style="font-weight:800; color:#1d4ed8;">{{ number_format($row['net_total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" style="text-align:center; padding:22px; color:#64748b;">لا توجد بيانات للفترة الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
