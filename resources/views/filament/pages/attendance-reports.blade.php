<x-filament-panels::page>
    @php
        $rows = $this->rows();
        $summary = $this->summary();
        $isRange = ($this->data['report_type'] ?? 'daily') === 'range';
        $colspan = $isRange ? 12 : 11;
        $reportService = app(\App\Services\AttendanceDailyReportService::class);
    @endphp

    <style>
        .report-wrap { direction: rtl; color: #0f172a; }

        /* Filters card: same style as the dashboard analysis filters. */
        .report-wrap .fi-section {
            background: #ffffff !important;
            border: none !important;
            border-radius: 18px !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -10px rgba(79, 70, 229, .18), inset 0 4px 0 #6366f1 !important;
            --tw-ring-shadow: 0 0 #0000 !important;
            --tw-ring-color: transparent !important;
            padding-top: 4px;
            overflow: hidden;
        }
        .report-wrap .fi-section-header {
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .report-wrap .fi-section-header-icon {
            width: 2.5rem;
            height: 2.5rem;
            padding: 9px;
            border-radius: 12px;
            background: #eef2ff;
            color: #4f46e5 !important;
            flex-shrink: 0;
        }
        .report-wrap .fi-section-header-heading {
            font-weight: 700;
            color: #1e293b;
        }
        .report-wrap .fi-section-header-description {
            color: #64748b;
            font-size: .8rem;
        }
        .report-wrap .fi-fo-field-label-content {
            font-weight: 600;
            color: #475569;
        }
        .report-wrap .fi-input-wrp {
            border-radius: 12px;
            background: #f8fafc;
            box-shadow: 0 0 0 1px #e2e8f0;
            transition: box-shadow .15s ease, background .15s ease;
        }
        .report-wrap .fi-input-wrp:focus-within {
            background: #ffffff;
            box-shadow: 0 0 0 2px #6366f1;
        }
        .report-wrap .fi-btn {
            border-radius: 12px !important;
            font-weight: 600;
            transition: background .15s, box-shadow .15s;
        }

        /* Buttons: one identity (indigo), soft variants for secondary actions. */
        .report-wrap .rb-primary { background: #6366f1 !important; color: #fff !important; box-shadow: 0 4px 12px rgba(99,102,241,.28) !important; }
        .report-wrap .rb-primary:hover { background: #4f46e5 !important; }
        .report-wrap .rb-soft { background: #c7d2fe !important; color: #312e81 !important; border: 1px solid #a5b4fc !important; box-shadow: none !important; }
        .report-wrap .rb-soft:hover { background: #a5b4fc !important; }
        .report-wrap .rb-ghost { background: #fff !important; color: #475569 !important; box-shadow: inset 0 0 0 1px #e2e8f0 !important; }
        .report-wrap .rb-ghost:hover { background: #f8fafc !important; }
        .report-wrap .rb-green { background: #ecfdf5 !important; color: #047857 !important; box-shadow: inset 0 0 0 1px #a7f3d0 !important; }
        .report-wrap .rb-green:hover { background: #d1fae5 !important; }

        .report-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 2px; }

        /* Slim indeterminate bar while the report loads. */
        .report-loading { margin-top: 10px; display: block; width: 100%; box-sizing: border-box; }
        .report-loading .bar {
            display: block; width: 100%; display: block;
            width: 100%;
            height: 4px;
            border-radius: 999px;
            background: #eef2ff;
            overflow: hidden;
            position: relative;
        }
        .report-loading .bar::after {
            content: '';
            position: absolute;
            top: 0;
            bottom: 0;
            width: 35%;
            border-radius: 999px;
            background: #6366f1;
            animation: report-load-slide 1.1s ease-in-out infinite;
        }
        @keyframes report-load-slide {
            0% { inset-inline-start: -35%; }
            100% { inset-inline-start: 100%; }
        }
        .report-loading .txt {
            margin-top: 6px;
            font-size: 12px;
            color: #64748b;
        }

        .report-period {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 18px;
            background: #eef2ff;
            color: #4f46e5;
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 700;
        }

        /* Summary cards: white cards, soft shadow, colored top strip per card. */
        .report-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
        .report-card {
            --rc-accent: #818cf8;
            background: #ffffff;
            border: none;
            border-radius: 18px;
            padding: 16px 16px 13px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -14px rgba(79, 70, 229, .18), inset 0 4px 0 var(--rc-accent);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -14px color-mix(in srgb, var(--rc-accent) 30%, transparent), inset 0 4px 0 var(--rc-accent);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .report-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 14px 28px -14px rgba(79, 70, 229, .25), inset 0 4px 0 var(--rc-accent);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 14px 28px -14px color-mix(in srgb, var(--rc-accent) 38%, transparent), inset 0 4px 0 var(--rc-accent);
        }
        .report-card .label { color: #64748b; font-size: 12px; font-weight: 600; margin-bottom: 6px; }
        .report-card .value { color: #0f172a; font-size: 24px; font-weight: 800; letter-spacing: -.01em; }
        .report-card.warn .value { color: #b45309; }
        .report-card.bad .value { color: #b91c1c; }
        .report-card.good .value { color: #166534; }

        /* Table card: white, soft shadow, calm blue top strip, tinted sticky header. */
        .report-table-box {
            margin-top: 16px;
            overflow: auto;
            background: #ffffff;
            border: none;
            border-radius: 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 8px 24px -14px rgba(114, 169, 200, .35), inset 0 4px 0 #72a9c8;
            max-height: 70vh;
            padding-top: 4px;
        }
        .report-table { width: 100%; min-width: 1180px; border-collapse: separate; border-spacing: 0; font-size: 13px; }
        .report-table th, .report-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; text-align: right; white-space: nowrap; vertical-align: middle; }
        .report-table thead th { position: sticky; top: 0; z-index: 2; background: #eef6fa; color: #47606f; font-weight: 700; font-size: 12px; border-bottom: 1px solid #dde9f0; }
        .report-table td { color: #111827; background: #ffffff; }
        .report-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .report-table tbody tr:hover td { background: #f1f5f9; transition: background-color 120ms ease; }
        .report-table tbody tr:last-child td { border-bottom: 0; }
        .num { text-align: center !important; direction: ltr; font-variant-numeric: tabular-nums; }
        .emp-name { font-weight: 700; }
        .shift-cell { color: #334155; }
        .badge { display: inline-flex; align-items: center; border-radius: 999px; padding: 4px 9px; font-size: 12px; font-weight: 700; margin: 1px; }

        @media print {
            .fi-page-header, .fi-page-sub-navigation, form button, .report-loading { display: none !important; }
            .report-table-box { max-height: none; box-shadow: none; border: 1px solid #e2e8f0; }
        }
        @media (max-width: 900px) { .report-summary { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 640px) {
            .report-summary { grid-template-columns: 1fr; }
            .report-actions .fi-btn { width: 100%; justify-content: center; }
            .report-wrap .fi-section-header { flex-direction: row; }
        }
    </style>

    <div class="report-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div class="report-actions">
                <x-filament::button type="submit" class="rb-primary" icon="heroicon-m-funnel">عرض التقرير</x-filament::button>
                @if ($this->canManageOfficialHolidays() && $this->officialHolidayCreateUrl())
                    <x-filament::button
                        tag="a"
                        href="{{ $this->officialHolidayCreateUrl() }}"
                        class="rb-soft"
                        icon="heroicon-m-calendar-days"
                    >
                        إضافة إجازة رسمية
                    </x-filament::button>
                @endif
                @if ($this->loaded)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" class="rb-ghost" icon="heroicon-m-printer">طباعة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" class="rb-ghost" icon="heroicon-m-document-text">حفظ PDF</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" class="rb-ghost" icon="heroicon-m-photo">حفظ صورة</x-filament::button>
                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" class="rb-green" icon="heroicon-m-arrow-down-tray">Excel</x-filament::button>
                @endif
            </div>

            <div class="report-loading" wire:loading.block wire:target="loadReport">
                <div class="bar"></div>
                <div class="txt">جاري تحميل التقرير...</div>
            </div>
        </form>

        @if ($this->loaded)
            <div>
                <span class="report-period">الفترة: {{ $this->periodLabel() }}</span>
            </div>

            <div class="report-summary">
                <div class="report-card" style="--rc-accent:#818cf8;">
                    <div class="label">إجمالي السجلات</div>
                    <div class="value">{{ $summary['count'] }}</div>
                </div>
                <div class="report-card good" style="--rc-accent:#6bbf9a;">
                    <div class="label">الحاضرون</div>
                    <div class="value">{{ $summary['present'] }}</div>
                </div>
                <div class="report-card warn" style="--rc-accent:#e3b56e;">
                    <div class="label">المتأخرون</div>
                    <div class="value">{{ $summary['late'] }}</div>
                </div>
                <div class="report-card bad" style="--rc-accent:#dc8b87;">
                    <div class="label">الغياب</div>
                    <div class="value">{{ $summary['absent'] }}</div>
                </div>
                <div class="report-card" style="--rc-accent:#a895c9;">
                    <div class="label">إضافي مسجل</div>
                    <div class="value">{{ $summary['overtime'] }}</div>
                </div>
                <div class="report-card" style="--rc-accent:#78b7a8;">
                    <div class="label">إضافي معتمد</div>
                    <div class="value">{{ $summary['approved_overtime'] }}</div>
                </div>
                <div class="report-card" style="--rc-accent:#72a9c8;">
                    <div class="label">إجمالي دقائق التأخير</div>
                    <div class="value">{{ $summary['late_minutes_total'] }}</div>
                </div>
                <div class="report-card" style="--rc-accent:#8295d1;">
                    <div class="label">إجمالي دقائق الإضافي</div>
                    <div class="value">{{ $summary['overtime_minutes_total'] }}</div>
                </div>
            </div>

            <div class="report-table-box">
                <table class="report-table">
                    <thead>
                        <tr>
                            @if ($isRange)
                                <th class="num">التاريخ</th>
                            @endif
                            <th>كود البصمة</th>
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
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php
                                $rowShift = $row->shift ?? $row->employee->shift;
                                $shiftTimes = $rowShift
                                    ? mb_substr((string) $rowShift->start_time, 0, 5) . ' - ' . mb_substr((string) $rowShift->end_time, 0, 5)
                                    : '';
                            @endphp
                            <tr>
                                @if ($isRange)
                                    <td class="num">{{ $row->work_date?->format('Y-m-d') ?? '-' }}</td>
                                @endif
                                <td>{{ $reportService->fingerprintCode($row) }}</td>
                                <td class="emp-name">{{ $row->employee->name ?? '-' }}</td>
                                <td>{{ $row->employee->department->name ?? '-' }}</td>
                                <td class="shift-cell" @if ($shiftTimes) title="{{ $shiftTimes }}" @endif>{{ $rowShift?->name ?? '-' }}</td>
                                <td>
                                    @php
                                        $badges = \App\Filament\Resources\Attendances\Tables\AttendancesTable::statusBadgesForRecord($row, (string) $row->status);
                                    @endphp
                                    @foreach ($badges as $badge)
                                        <span class="badge" style="background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};">{{ $badge['label'] }}</span>
                                    @endforeach
                                </td>
                                <td class="num" title="{{ $row->check_in_time?->format('Y-m-d H:i') }}">{{ $row->check_in_time?->format('H:i') ?? '-' }}</td>
                                <td class="num" title="{{ $row->check_out_time?->format('Y-m-d H:i') }}">{{ $row->check_out_time?->format('H:i') ?? '-' }}</td>
                                <td class="num">{{ $reportService->formatMinutes($row->late_minutes) }}</td>
                                <td class="num">{{ $reportService->formatMinutes($row->early_leave_minutes) }}</td>
                                <td class="num">{{ $reportService->formatMinutes($row->overtime_minutes) }}</td>
                                <td>{{ $row->overtimeApprover?->name ?? ($row->overtime_approved_at ? 'معتمد' : '-') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $colspan }}" style="text-align:center; padding:22px; color:#64748b;">لا توجد بيانات مطابقة للفلاتر الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
