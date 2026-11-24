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
        .report-card.warn .value { color:#b45309; }
        .report-card.bad .value { color:#b91c1c; }
        .report-card.good .value { color:#166534; }
        .report-table-box { margin-top:16px; overflow:auto; background:#fff; border:1px solid #e2e8f0; border-radius:10px; color:#0f172a; }
        .report-table { width:100%; min-width:1320px; border-collapse:collapse; font-size:13px; }
        .report-table th, .report-table td { padding:11px 10px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
        .report-table th { background:#f8fafc; color:#475569; font-weight:700; }
        .report-table td { color:#111827; }
        .report-table tbody tr:hover { background:#f8fafc; }
        .num { text-align:center !important; direction:ltr; font-variant-numeric:tabular-nums; }
        .badge { display:inline-flex; align-items:center; border-radius:999px; padding:4px 9px; font-size:12px; font-weight:700; }
        .badge.present { background:#dcfce7; color:#166534; }
        .badge.late { background:#fef3c7; color:#b45309; }
        .badge.absent, .badge.rejected_leave, .badge.wrong_shift { background:#fee2e2; color:#b91c1c; }
        .badge.leave, .badge.off_day { background:#e0f2fe; color:#0369a1; }
        .badge.overtime { background:#ede9fe; color:#6d28d9; }
        @media print { .fi-page-header, .fi-page-sub-navigation, form button { display:none !important; } }
        @media (max-width: 900px) { .report-summary { grid-template-columns:1fr 1fr; } }
        @media (max-width: 640px) { .report-summary { grid-template-columns:1fr; } }
    </style>

    <div class="report-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div style="display:flex; gap:12px; flex-wrap:wrap;">
                <x-filament::button type="submit" icon="heroicon-m-funnel">عرض التقرير</x-filament::button>
                @if ($this->canManageOfficialHolidays() && $this->officialHolidayCreateUrl())
                    <x-filament::button
                        tag="a"
                        href="{{ $this->officialHolidayCreateUrl() }}"
                        color="warning"
                        icon="heroicon-m-calendar-days"
                    >
                        إضافة إجازة رسمية
                    </x-filament::button>
                @endif
                @if ($this->loaded)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" color="gray" icon="heroicon-m-printer">طباعة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" color="gray" icon="heroicon-m-document-text">حفظ PDF</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" color="gray" icon="heroicon-m-photo">حفظ صورة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" color="success" icon="heroicon-m-arrow-down-tray">Excel</x-filament::button>
                @endif
            </div>
        </form>

        @if ($this->loaded)
            <div style="margin-top:14px; font-size:13px; color:#64748b;">
                الفترة: {{ $this->periodLabel() }}
            </div>

            <div class="report-summary">
                <div class="report-card">
                    <div class="label">إجمالي السجلات</div>
                    <div class="value">{{ $summary['count'] }}</div>
                </div>
                <div class="report-card good">
                    <div class="label">الحاضرون</div>
                    <div class="value">{{ $summary['present'] }}</div>
                </div>
                <div class="report-card warn">
                    <div class="label">المتأخرون</div>
                    <div class="value">{{ $summary['late'] }}</div>
                </div>
                <div class="report-card bad">
                    <div class="label">الغياب</div>
                    <div class="value">{{ $summary['absent'] }}</div>
                </div>
            </div>

            <div class="report-summary" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="report-card">
                    <div class="label">إضافي مسجل</div>
                    <div class="value">{{ $summary['overtime'] }}</div>
                </div>
                <div class="report-card">
                    <div class="label">إضافي معتمد</div>
                    <div class="value">{{ $summary['approved_overtime'] }}</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي دقائق التأخير</div>
                    <div class="value">{{ $summary['late_minutes_total'] }}</div>
                </div>
                <div class="report-card">
                    <div class="label">إجمالي دقائق الإضافي</div>
                    <div class="value">{{ $summary['overtime_minutes_total'] }}</div>
                </div>
            </div>

            <div class="report-table-box">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>الكود</th>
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
                            <th>الملاحظات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->employee->employee_code ?? '-' }}</td>
                                <td style="font-weight:700;">{{ $row->employee->name ?? '-' }}</td>
                                <td>{{ $row->employee->department->name ?? '-' }}</td>
                                <td>
                                    @php
                                        $shiftNames = collect([$row->employee->shift?->name])
                                            ->merge($row->employee->relationLoaded('shifts') ? $row->employee->shifts->pluck('name') : $row->employee->shifts()->pluck('name'))
                                            ->filter()
                                            ->unique()
                                            ->values();
                                    @endphp
                                    {{ $shiftNames->isNotEmpty() ? $shiftNames->implode('، ') : '-' }}
                                </td>
                                <td>
                                    @php
                                        $badges = \App\Filament\Resources\Attendances\Tables\AttendancesTable::statusBadgesForRecord($row, (string) $row->status);
                                    @endphp
                                    @foreach ($badges as $badge)
                                        <span class="badge" style="background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};">{{ $badge['label'] }}</span>
                                    @endforeach
                                </td>
                                <td class="num">{{ $row->check_in_time?->format('Y-m-d H:i') ?? '-' }}</td>
                                <td class="num">{{ $row->check_out_time?->format('Y-m-d H:i') ?? '-' }}</td>
                                <td class="num">{{ (int) $row->late_minutes }}</td>
                                <td class="num">{{ (int) $row->early_leave_minutes }}</td>
                                <td class="num">{{ (int) $row->overtime_minutes }}</td>
                                <td>{{ $row->overtimeApprover?->name ?? ($row->overtime_approved_at ? 'معتمد' : '-') }}</td>
                                <td>{{ $row->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="text-align:center; padding:22px; color:#64748b;">لا توجد بيانات مطابقة للفلاتر الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
