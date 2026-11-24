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
        .report-card.warn .value { color:#b45309; }
        .report-table-box { margin-top:16px; overflow:auto; background:#fff; border:1px solid #e2e8f0; border-radius:10px; color:#0f172a; }
        .report-table { width:100%; min-width:1200px; border-collapse:collapse; font-size:13px; }
        .report-table th, .report-table td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        .report-table th { background:#f8fafc; color:#475569; font-weight:700; }
        .report-table td { color:#111827; }
        .report-table tbody tr:hover { background:#f8fafc; }
        .num { text-align:center !important; direction:ltr; font-variant-numeric:tabular-nums; }
        .state { display:inline-flex; border-radius:999px; padding:4px 10px; font-size:12px; font-weight:700; }
        .state.active { background:#dcfce7; color:#166534; }
        .state.inactive { background:#fee2e2; color:#b91c1c; }
        @media print { .fi-page-header, .fi-page-sub-navigation, form button { display:none !important; } }
        @media (max-width: 900px) { .report-summary { grid-template-columns:1fr 1fr; } }
        @media (max-width: 640px) { .report-summary { grid-template-columns:1fr; } }
    </style>

    <div class="report-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <x-filament::button type="submit" icon="heroicon-m-funnel">عرض التقرير</x-filament::button>
                @if ($this->loaded)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" color="gray" icon="heroicon-m-printer">طباعة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" color="gray" icon="heroicon-m-document-text">حفظ PDF</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" color="gray" icon="heroicon-m-photo">حفظ صورة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" color="success" icon="heroicon-m-arrow-down-tray">Excel</x-filament::button>
                @endif
            </div>
        </form>

        @if ($this->loaded)
            <div class="report-summary">
                <div class="report-card">
                    <div class="label">عدد السلف</div>
                    <div class="value">{{ $summary['count'] }}</div>
                </div>
                <div class="report-card good">
                    <div class="label">السلف النشطة</div>
                    <div class="value">{{ $summary['active_count'] }}</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي قيمة السلف</div>
                    <div class="value">{{ number_format($summary['total_amount'], 2) }} EGP</div>
                </div>
                <div class="report-card warn">
                    <div class="label">المستحق حتى التاريخ</div>
                    <div class="value">{{ number_format($summary['due_this_month_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-summary">
                <div class="report-card">
                    <div class="label">إجمالي المسدد</div>
                    <div class="value">{{ number_format($summary['deducted_total'], 2) }} EGP</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي المتبقي</div>
                    <div class="value">{{ number_format($summary['remaining_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="report-table-box">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>القسم</th>
                            <th>الحالة</th>
                            <th class="num">قيمة السلفة</th>
                            <th class="num">القسط الشهري</th>
                            <th class="num">عدد الأقساط</th>
                            <th class="num">أقساط مسددة</th>
                            <th class="num">المسدد</th>
                            <th class="num">أقساط متبقية</th>
                            <th class="num">المتبقي</th>
                            <th class="num">المستحق حتى التاريخ</th>
                            <th>تاريخ البداية</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td style="font-weight:700;">{{ $row['employee_name'] }}</td>
                                <td>{{ $row['employee_code'] }}</td>
                                <td>{{ $row['department_name'] }}</td>
                                <td>
                                    <span class="state {{ $row['is_active'] ? 'active' : 'inactive' }}">
                                        {{ $row['is_active'] ? 'نشطة' : 'غير نشطة' }}
                                    </span>
                                </td>
                                <td class="num">{{ number_format($row['amount'], 2) }}</td>
                                <td class="num">{{ number_format($row['monthly_installment'], 2) }}</td>
                                <td class="num">{{ $row['installment_months'] }}</td>
                                <td class="num">{{ $row['deducted_count'] }}</td>
                                <td class="num">{{ number_format($row['deducted_total'], 2) }}</td>
                                <td class="num">{{ $row['remaining_installments'] }}</td>
                                <td class="num">{{ number_format($row['remaining_balance'], 2) }}</td>
                                <td class="num">{{ number_format($row['due_this_month'], 2) }}</td>
                                <td>{{ $row['start_date']?->format('Y-m-d') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" style="text-align:center; padding:22px; color:#64748b;">لا توجد بيانات مطابقة للفلاتر الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
