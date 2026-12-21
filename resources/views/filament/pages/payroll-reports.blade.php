<x-filament-panels::page>
    @php
        $items = $this->filteredItems();
        $summary = $this->reportSummary();
        $formatMinutesAsTime = fn ($minutes) => sprintf('%02d:%02d', intdiv((int) round((float) $minutes), 60), ((int) round((float) $minutes)) % 60);

        // نفس فلاتر التقرير تنتقل إلى كشوف الرواتب الرسمية.
        $payslipFilters = array_filter([
            'department_id' => $this->data['department_id'] ?? null,
            'shift_id' => $this->data['shift_id'] ?? null,
            'employee_query' => $this->data['employee_query'] ?? null,
        ], fn ($value) => ! is_null($value) && $value !== '');
    @endphp

    <style>
        .reports-wrap { direction: rtl; color: #0f172a; font-feature-settings: 'tnum'; }
        .reports-wrap .fi-sc-section, .reports-wrap .fi-section { border: 0 !important; border-radius: 18px !important; background: #fff !important; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 #818cf8 !important; overflow: hidden; }
        .reports-wrap .fi-input-wrp, .reports-wrap .fi-select-input, .reports-wrap input[type=text], .reports-wrap input[type=date] { border-radius: 12px !important; background: #f8fafc; }
        .reports-wrap .fi-input-wrp:focus-within { box-shadow: 0 0 0 3px rgba(129,140,248,.25) !important; }

        /* Buttons: one identity (indigo), soft variants for secondary actions */
        .reports-wrap .fi-btn { border-radius: 12px !important; font-weight: 600; transition: background .15s, box-shadow .15s; }
        .reports-wrap .rb-primary { background: #6366f1 !important; color: #fff !important; box-shadow: 0 4px 12px rgba(99,102,241,.28) !important; }
        .reports-wrap .rb-primary:hover { background: #4f46e5 !important; }
        .reports-wrap .rb-soft { background: #eef2ff !important; color: #4338ca !important; box-shadow: none !important; }
        .reports-wrap .rb-soft:hover { background: #e0e7ff !important; }
        .reports-wrap .rb-ghost { background: #fff !important; color: #475569 !important; box-shadow: inset 0 0 0 1px #e2e8f0 !important; }
        .reports-wrap .rb-ghost:hover { background: #f8fafc !important; }
        .reports-wrap .rb-green { background: #ecfdf5 !important; color: #047857 !important; box-shadow: inset 0 0 0 1px #a7f3d0 !important; }
        .reports-wrap .rb-green:hover { background: #d1fae5 !important; }

        .reports-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 2px; }

        /* Slim indeterminate bar while the report loads. */
        .report-loading { margin-top: 10px; display: block; width: 100%; box-sizing: border-box; }
        .report-loading .bar { display: block; width: 100%; height: 4px; border-radius: 999px; background: #eef2ff; overflow: hidden; position: relative; }
        .report-loading .bar::after { content: ''; position: absolute; top: 0; bottom: 0; width: 35%; border-radius: 999px; background: #6366f1; animation: report-load-slide 1.1s ease-in-out infinite; }
        @keyframes report-load-slide { 0% { inset-inline-start: -35%; } 100% { inset-inline-start: 100%; } }
        .report-loading .txt { margin-top: 6px; font-size: 12px; color: #64748b; }

        .reports-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
        .reports-card { position: relative; border: 0; border-radius: 18px; background: #fff; padding: 18px 16px 14px; color: #0f172a; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05); }
        .reports-card::before { content: ''; position: absolute; inset-inline: 0; top: 0; height: 4px; background: #818cf8; }
        .reports-card.deduct::before { background: #fca5a5; }
        .reports-card.net::before { background: #6ee7b7; }
        .reports-card.gross::before { background: #5eead4; }
        .reports-card .label { color: #64748b; font-size: 12px; margin-bottom: 8px; }
        .reports-card .value { color: #0f172a; font-size: 24px; font-weight: 800; line-height: 1.1; }
        .reports-card.net .value { color: #047857; }
        .reports-card.deduct .value { color: #b91c1c; }

        .reports-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .reports-chip { border-radius: 999px; background: #eef2ff; color: #4338ca; font-size: 12px; font-weight: 600; padding: 6px 12px; }
        .reports-chip.warm { background: #fef3c7; color: #92400e; }
        .reports-chip.green { background: #ecfdf5; color: #047857; }
        .reports-chip.red { background: #fee2e2; color: #b91c1c; }

        .reports-table-box { margin-top: 16px; border: 0; border-radius: 18px; overflow: auto; max-height: 70vh; background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 #818cf8; }
        .reports-table { width: 100%; min-width: 1560px; border-collapse: separate; border-spacing: 0; table-layout: fixed; font-size: 13px; }
        .reports-table col.col-code { width: 92px; }
        .reports-table col.col-name { width: 120px; }
        .reports-table col.col-dept { width: 100px; }
        .reports-table col.col-shift { width: 280px; }
        .reports-table col.col-num { width: 110px; }
        .reports-table th, .reports-table td { padding: 11px 10px; border-bottom: 1px solid #f1f5f9; text-align: right; box-sizing: border-box; }
        .reports-table th { position: sticky; top: 0; z-index: 1; background: #eef2ff; color: #3730a3; font-weight: 700; white-space: nowrap; padding-top: 16px; }
        .reports-table td { color: #111827; white-space: nowrap; }
        .reports-table td.wrap { white-space: normal; overflow-wrap: anywhere; word-break: break-word; line-height: 1.45; vertical-align: top; }
        .employee-name-cell { font-weight: 700; }
        .shift-list { display: flex; flex-wrap: wrap; gap: 6px; }
        .shift-pill { display: inline-flex; max-width: 100%; padding: 3px 10px; border-radius: 999px; background: #eef2ff; color: #4338ca; white-space: normal; overflow-wrap: anywhere; word-break: break-word; line-height: 1.35; }
        .reports-table tbody tr:nth-child(even) td { background: #fafbff; }
        .reports-table tbody tr:hover td { background: #f1f5f9; }
        .num { text-align: center !important; direction: ltr; font-variant-numeric: tabular-nums; }
        .plus { color: #047857; font-weight: 700; }
        .minus { color: #b91c1c; font-weight: 700; }
        .net { color: #4338ca; font-weight: 800; }

        .preview-grid { margin-top: 18px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        .preview-card { position: relative; border: 0; border-radius: 18px; background: #fff; padding: 18px 16px 14px; min-height: 240px; color: #0f172a; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05); }
        .preview-card::before { content: ''; position: absolute; inset-inline: 0; top: 0; height: 4px; background: #818cf8; }
        .preview-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; align-items: start; }
        .preview-name { color: #0f172a; font-weight: 800; font-size: 15px; white-space: normal; overflow-wrap: anywhere; word-break: break-word; }
        .preview-code { color: #64748b; font-size: 12px; margin-top: 4px; }
        .preview-net { color: #4338ca; background: #eef2ff; border-radius: 999px; padding: 4px 10px; font-weight: 800; font-size: 14px; white-space: nowrap; }
        .preview-slip { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 6px 12px; border-radius: 999px; background: #eef2ff; color: #4338ca !important; font-size: 12px; font-weight: 700; text-decoration: none; }
        .preview-slip:hover { background: #e0e7ff; }
        .preview-list { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 12px; font-size: 12px; }
        .preview-list .k { color: #64748b; }
        .preview-list .v { text-align: left; direction: ltr; font-variant-numeric: tabular-nums; color: #0f172a; font-weight: 700; }

        @media print { .fi-page-header, .fi-page-sub-navigation, form button, .reports-actions, .report-loading, .pay-status { display: none !important; } .reports-table-box { max-height: none; box-shadow: none; } }
        @media (max-width: 1100px) { .reports-summary, .preview-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 760px) { .reports-summary, .preview-grid { grid-template-columns: 1fr; } .reports-actions .fi-btn { width: 100%; justify-content: center; } .reports-card .value { font-size: 20px; } }
    </style>

    <div class="reports-wrap">
        <form wire:submit="loadReport" style="display:grid; gap:16px;">
            {{ $this->form }}

            <div class="reports-actions">
                <x-filament::button type="submit" class="rb-primary" icon="heroicon-m-funnel">
                    عرض التقرير
                </x-filament::button>

                @if ($this->canRecalculate())
                    <x-filament::button type="button" class="rb-soft" icon="heroicon-m-arrow-path" wire:click="recalculateReport">
                        إعادة الحساب
                    </x-filament::button>
                @endif

                @if ($run)
                    <x-filament::button tag="a" href="{{ $this->exportUrl('print') }}" target="_blank" class="rb-ghost" icon="heroicon-m-printer">
                        طباعة
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('pdf') }}" target="_blank" class="rb-ghost" icon="heroicon-m-document-text">
                        حفظ PDF
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('image') }}" target="_blank" class="rb-ghost" icon="heroicon-m-photo">
                        حفظ صورة
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ route('payroll-payslips.bulk', ['run' => $run->id] + $payslipFilters) }}" target="_blank" class="rb-soft" icon="heroicon-m-identification">
                        كشوف الرواتب الرسمية
                    </x-filament::button>

                    <x-filament::button tag="a" href="{{ $this->exportUrl('excel') }}" class="rb-green" icon="heroicon-m-arrow-down-tray">
                        Excel
                    </x-filament::button>
                @endif
            </div>

            <div class="report-loading" wire:loading.block wire:target="loadReport, recalculateReport">
                <div class="bar"></div>
                <div class="txt">جاري تحميل التقرير...</div>
            </div>
        </form>

        @if ($run)
            @include('filament.partials.payroll-approval')

            <div class="reports-summary">
                <div class="reports-card">
                    <div class="label">عدد الموظفين بعد الفلاتر</div>
                    <div class="value">{{ $summary['employees_count'] }}</div>
                </div>
                <div class="reports-card gross">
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
                <div class="reports-chip green">إضافي: {{ number_format($summary['overtime_total'], 2) }} EGP</div>
                <div class="reports-chip green">مكافآت: {{ number_format($summary['bonus_total'], 2) }} EGP</div>
                <div class="reports-chip green">مكافآت مدفوعة: {{ number_format($summary['paid_bonus_total'], 2) }} EGP</div>
                <div class="reports-chip red">غياب: {{ $summary['absence_days_total'] }} يوم</div>
                <div class="reports-chip warm">تأخير: {{ $summary['delay_minutes_total'] }} دقيقة</div>
                <div class="reports-chip warm">خروج مبكر: {{ $summary['early_leave_minutes_total'] }} دقيقة</div>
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
                                <td class="num" style="color:#047857; font-weight:700;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</td>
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
                                    <div class="k">مكافأة</div><div class="v" style="color:#047857;">{{ number_format((float) $item->bonus, 2) }}</div>
                                    <div class="k">مكافأة مدفوعة</div><div class="v" style="color:#047857;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</div>
                                    <div class="k">إضافي</div><div class="v" style="color:#047857;">{{ number_format((float) $item->overtime_pay, 2) }}</div>
                                    <div class="k">تأخير</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->delay_deduction, 2) }}</div>
                                    <div class="k">خروج مبكر</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->early_leave_deduction, 2) }}</div>
                                    <div class="k">غياب</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->absence_deduction, 2) }}</div>
                                    <div class="k">التأمينات</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->insurance_deduction, 2) }}</div>
                                    <div class="k">إداري</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->admin_deduction, 2) }}</div>
                                    <div class="k">خصم CL</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->cl_deduction, 2) }}</div>
                                    <div class="k">قسط السلفة</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->loan_deduction, 2) }}</div>
                                </div>
                            <a class="preview-slip" href="{{ route('payroll-payslips.single', ['run' => $run->id, 'item' => $item->id]) }}" target="_blank">كشف راتب رسمي</a>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>



