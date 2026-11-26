<x-filament-panels::page>
    @php
        $items = $this->filteredItems();
        $summary = $this->reportSummary();
        $formatMinutesAsTime = fn ($minutes) => sprintf('%02d:%02d', intdiv((int) round((float) $minutes), 60), ((int) round((float) $minutes)) % 60);
    @endphp

    <style>
        .reports-wrap {
            direction: rtl;
            color: #0f172a;
        }
        .reports-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 14px;
        }
        .reports-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-top: 18px;
        }
        .reports-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            padding: 14px;
            color: #0f172a;
        }
        .reports-card .label {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 8px;
        }
        .reports-card .value {
            color: #0f172a;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.1;
        }
        .reports-card.net .value {
            color: #166534;
        }
        .reports-card.deduct .value {
            color: #b91c1c;
        }
        .reports-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
        }
        .reports-chip {
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            font-size: 12px;
            padding: 6px 10px;
        }
        .reports-table-box {
            margin-top: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow-x: auto;
            background: #fff;
            color: #0f172a;
        }
        .reports-table {
            width: 100%;
            min-width: 1560px;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 13px;
        }
        .reports-table col.col-code { width: 92px; }
        .reports-table col.col-name { width: 120px; }
        .reports-table col.col-dept { width: 100px; }
        .reports-table col.col-shift { width: 280px; }
        .reports-table col.col-num { width: 110px; }
        .reports-table th,
        .reports-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #f1f5f9;
            text-align: right;
            box-sizing: border-box;
        }
        .reports-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            white-space: nowrap;
        }
        .reports-table td {
            color: #111827;
            white-space: nowrap;
        }
        .reports-table td.wrap {
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.45;
            vertical-align: top;
        }
        .employee-name-cell {
            font-weight: 700;
        }
        .shift-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .shift-pill {
            display: inline-flex;
            max-width: 100%;
            padding: 3px 8px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.35;
        }
        .reports-table tbody tr:hover {
            background: #f8fafc;
        }
        .num {
            text-align: center !important;
            direction: ltr;
            font-variant-numeric: tabular-nums;
        }
        .plus {
            color: #166534;
            font-weight: 700;
        }
        .minus {
            color: #b91c1c;
            font-weight: 700;
        }
        .net {
            color: #1d4ed8;
            font-weight: 800;
        }
        .preview-grid {
            margin-top: 18px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        .preview-card {
            border: 1px solid #dbeafe;
            border-radius: 10px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
            padding: 14px;
            min-height: 240px;
            color: #0f172a;
        }
        .preview-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
            align-items: start;
        }
        .preview-name {
            color: #0f172a;
            font-weight: 800;
            font-size: 15px;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .preview-code {
            color: #64748b;
            font-size: 12px;
            margin-top: 4px;
        }
        .preview-net {
            color: #1d4ed8;
            font-weight: 800;
            font-size: 15px;
            white-space: nowrap;
        }
        .preview-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 12px;
            font-size: 12px;
        }
        .preview-list .k {
            color: #64748b;
        }
        .preview-list .v {
            text-align: left;
            direction: ltr;
            font-variant-numeric: tabular-nums;
            color: #0f172a;
            font-weight: 700;
        }
        @media (max-width: 1100px) {
            .reports-summary,
            .preview-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (max-width: 760px) {
            .reports-summary,
            .preview-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="reports-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div class="reports-actions">
                <x-filament::button type="submit" icon="heroicon-m-funnel">
                    عرض التقرير
                </x-filament::button>

                @if ($this->canRecalculate())
                    <x-filament::button type="button" color="primary" icon="heroicon-m-arrow-path" wire:click="recalculateReport">
                        إعادة الحساب
                    </x-filament::button>
                @endif

                @if ($run)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" color="gray" icon="heroicon-m-printer">
                        طباعة
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" color="gray" icon="heroicon-m-document-text">
                        حفظ PDF
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" color="gray" icon="heroicon-m-photo">
                        حفظ صورة
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" color="success" icon="heroicon-m-arrow-down-tray">
                        Excel
                    </x-filament::button>
                @endif
            </div>
        </form>

        @if ($run)
            @include('filament.partials.payroll-approval')

            <div class="reports-summary">
                <div class="reports-card">
                    <div class="label">عدد الموظفين بعد الفلاتر</div>
                    <div class="value">{{ $summary['employees_count'] }}</div>
                </div>
                <div class="reports-card">
                    <div class="label">إجمالي المستحقات</div>
                    <div class="value">{{ number_format($summary['gross_total'], 2) }} EGP</div>
                </div>
                <div class="reports-card deduct">
                    <div class="label">إجمالي الخصومات</div>
                    <div class="value">{{ number_format($summary['deductions_total'], 2) }} EGP</div>
                </div>
                <div class="reports-card net">
                    <div class="label">صافي الصرف</div>
                    <div class="value">{{ number_format($summary['net_total'], 2) }} EGP</div>
                </div>
            </div>

            <div class="reports-meta">
                <div class="reports-chip">{{ $run->company->name }}</div>
                <div class="reports-chip">{{ $run->period_start->format('Y-m-d') }} / {{ $run->period_end->format('Y-m-d') }}</div>
                <div class="reports-chip">إضافي: {{ number_format($summary['overtime_total'], 2) }} EGP</div>
                <div class="reports-chip">مكافآت: {{ number_format($summary['bonus_total'], 2) }} EGP</div>
                <div class="reports-chip">مكافآت مدفوعة: {{ number_format($summary['paid_bonus_total'], 2) }} EGP</div>
                <div class="reports-chip">غياب: {{ $summary['absence_days_total'] }} يوم</div>
                <div class="reports-chip">تأخير: {{ $summary['delay_minutes_total'] }} دقيقة</div>
                <div class="reports-chip">خروج مبكر: {{ $summary['early_leave_minutes_total'] }} دقيقة</div>
            </div>

            <div class="reports-table-box">
                <table class="reports-table">
                    <colgroup>
                        <col class="col-code">
                        <col class="col-name">
                        <col class="col-dept">
                        <col class="col-shift">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                        <col class="col-num">
                    </colgroup>
                    <thead>
        <tr>
            <th>الكود</th>
            <th>الموظف</th>
            <th>القسم</th>
            <th>الوردية</th>
            <th class="num">الأساسي</th>
            <th class="num">إضافي</th>
            <th class="num">مكافأة شهرية</th>
            <th class="num">مكافأة مدفوعة</th>
            <th class="num">خصم التأخير</th>
            <th class="num">خصم الخروج المبكر</th>
            <th class="num">خصم الغياب</th>
            <th class="num">التأمينات</th>
            <th class="num">الخصم الإداري</th>
            <th class="num">خصم CL</th>
            <th class="num">قسط السلفة</th>
            <th class="num">الصافي</th>
        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>{{ $item->employee->employee_code }}</td>
                                <td class="wrap employee-name-cell">{{ $item->employee->name }}</td>
                                <td>{{ $item->employee->department->name ?? '-' }}</td>
                                <td class="wrap">
                                    @php
                                        $shiftNames = collect([$item->employee->shift?->name])
                                            ->merge($item->employee->relationLoaded('shifts') ? $item->employee->shifts->pluck('name') : $item->employee->shifts()->pluck('name'))
                                            ->filter()
                                            ->unique()
                                            ->values();
                                    @endphp
                                    @if ($shiftNames->isNotEmpty())
                                        <div class="shift-list">
                                            @foreach ($shiftNames as $shiftName)
                                                <span class="shift-pill">{{ $shiftName }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="num">{{ number_format((float) $item->base_salary, 2) }}</td>
                                <td class="num plus">{{ number_format((float) $item->overtime_pay, 2) }} ({{ $formatMinutesAsTime(((float) ($item->overtime_hours ?? 0)) * 60) }})</td>
                                <td class="num plus">{{ number_format((float) $item->bonus, 2) }}</td>
                                <td class="num" style="color:#0f766e; font-weight:700;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</td>
                                <td class="num minus">{{ number_format((float) $item->delay_deduction, 2) }} ({{ $formatMinutesAsTime($item->delay_minutes ?? 0) }})</td>
                                <td class="num minus">{{ number_format((float) $item->early_leave_deduction, 2) }} ({{ $formatMinutesAsTime($item->early_leave_minutes ?? 0) }})</td>
                                <td class="num minus">{{ number_format((float) $item->absence_deduction, 2) }}</td>
                                <td class="num minus">{{ number_format((float) $item->insurance_deduction, 2) }}</td>
                                <td class="num minus">{{ number_format((float) $item->admin_deduction, 2) }}</td>
                                <td class="num minus">{{ number_format((float) $item->cl_deduction, 2) }}</td>
                                <td class="num minus">{{ number_format((float) $item->loan_deduction, 2) }}</td>
                                <td class="num net">{{ number_format((float) $item->net_salary, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" style="text-align:center; padding:22px; color:#64748b;">لا توجد بيانات مطابقة للفلاتر الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->isNotEmpty())
                <div class="preview-grid">
                    @foreach ($items as $item)
                        <div class="preview-card">
                            <div class="preview-head">
                                <div>
                                    <div class="preview-name">{{ $item->employee->name }}</div>
                                    <div class="preview-code">{{ $item->employee->employee_code }}</div>
                                </div>
                                <div class="preview-net">{{ number_format((float) $item->net_salary, 2) }} EGP</div>
                            </div>
                                <div class="preview-list">
                                    <div class="k">الأساسي</div><div class="v">{{ number_format((float) $item->base_salary, 2) }}</div>
                                    <div class="k">مكافأة</div><div class="v" style="color:#166534;">{{ number_format((float) $item->bonus, 2) }}</div>
                                    <div class="k">مكافأة مدفوعة</div><div class="v" style="color:#0f766e;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</div>
                                    <div class="k">إضافي</div><div class="v" style="color:#166534;">{{ number_format((float) $item->overtime_pay, 2) }}</div>
                                    <div class="k">تأخير</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->delay_deduction, 2) }}</div>
                                    <div class="k">خروج مبكر</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->early_leave_deduction, 2) }}</div>
                                    <div class="k">غياب</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->absence_deduction, 2) }}</div>
                                    <div class="k">التأمينات</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->insurance_deduction, 2) }}</div>
                                    <div class="k">إداري</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->admin_deduction, 2) }}</div>
                                    <div class="k">خصم CL</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->cl_deduction, 2) }}</div>
                                    <div class="k">قسط السلفة</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->loan_deduction, 2) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>

