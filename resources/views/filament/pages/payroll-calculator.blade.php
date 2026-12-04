<x-filament-panels::page>
    <style>
        .payroll-wrap { direction: rtl; color: #0f172a; font-feature-settings: 'tnum'; }
        .payroll-wrap .fi-sc-section, .payroll-wrap .fi-section { border: 0 !important; border-radius: 18px !important; background: #fff !important; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 #818cf8 !important; overflow: hidden; }
        .payroll-wrap .fi-input-wrp, .payroll-wrap .fi-select-input, .payroll-wrap input[type=text], .payroll-wrap input[type=date] { border-radius: 12px !important; background: #f8fafc; }
        .payroll-wrap .fi-input-wrp:focus-within { box-shadow: 0 0 0 3px rgba(129,140,248,.25) !important; }

        /* Buttons: indigo identity */
        .payroll-wrap .fi-btn { border-radius: 12px !important; font-weight: 600; transition: background .15s, box-shadow .15s; }
        .payroll-wrap .rb-primary { background: #6366f1 !important; color: #fff !important; box-shadow: 0 4px 12px rgba(99,102,241,.28) !important; }
        .payroll-wrap .rb-primary:hover { background: #4f46e5 !important; }
        .payroll-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 2px; }

        /* Full-width loading bar */
        .report-loading { margin-top: 10px; display: block; width: 100%; box-sizing: border-box; }
        .report-loading .bar { display: block; width: 100%; height: 4px; border-radius: 999px; background: #eef2ff; overflow: hidden; position: relative; }
        .report-loading .bar::after { content: ''; position: absolute; top: 0; bottom: 0; width: 35%; border-radius: 999px; background: #6366f1; animation: report-load-slide 1.1s ease-in-out infinite; }
        @keyframes report-load-slide { 0% { inset-inline-start: -35%; } 100% { inset-inline-start: 100%; } }
        .report-loading .txt { margin-top: 6px; font-size: 12px; color: #64748b; }

        .payroll-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
        .payroll-card { position: relative; border: 0; border-radius: 18px; background: #fff; padding: 18px 16px 14px; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05); }
        .payroll-card::before { content: ''; position: absolute; inset-inline: 0; top: 0; height: 4px; background: #5eead4; }
        .payroll-card.deduct::before { background: #fca5a5; }
        .payroll-card.net::before { background: #6ee7b7; }
        .payroll-card .label { color: #64748b; font-size: 12px; margin-bottom: 8px; }
        .payroll-card .value { font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.1; }
        .payroll-card.deduct .value { color: #b91c1c; }
        .payroll-card.net .value { color: #047857; }

        .payroll-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .payroll-chip { border-radius: 999px; background: #eef2ff; color: #4338ca; font-size: 12px; font-weight: 600; padding: 6px 12px; }

        .payroll-table-box { margin-top: 16px; border: 0; border-radius: 18px; overflow: auto; max-height: 70vh; background: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05), inset 0 4px 0 #818cf8; }
        .payroll-table { width: 100%; min-width: 1100px; border-collapse: separate; border-spacing: 0; font-size: 13px; table-layout: fixed; }
        .payroll-table col.col-code { width: 90px; }
        .payroll-table col.col-name { width: 230px; }
        .payroll-table col.col-num { width: 115px; }
        .payroll-table thead th { position: sticky; top: 0; z-index: 1; background: #eef2ff; color: #3730a3; font-weight: 700; text-align: right; padding: 16px 10px 11px; border-bottom: 1px solid #e0e7ff; white-space: nowrap; box-sizing: border-box; }
        .payroll-table tbody td { padding: 11px 10px; border-bottom: 1px solid #f1f5f9; color: #111827; white-space: nowrap; box-sizing: border-box; }
        .payroll-table tbody tr:nth-child(even) td { background: #fafbff; }
        .payroll-table tbody tr:hover td { background: #f1f5f9; }
        .num { text-align: center; direction: ltr; font-variant-numeric: tabular-nums; }
        .payroll-table th.num { text-align: center; }
        .plus { color: #047857 !important; font-weight: 700; }
        .minus { color: #b91c1c !important; font-weight: 700; }
        .net { color: #4338ca !important; font-size: 14px; font-weight: 800; }

        .mobile-cards { display: none; margin-top: 14px; gap: 12px; }
        .mobile-card { position: relative; border: 0; border-radius: 18px; background: #fff; padding: 18px 14px 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05); }
        .mobile-card::before { content: ''; position: absolute; inset-inline: 0; top: 0; height: 4px; background: #818cf8; }
        .mobile-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
        .mobile-name { font-size: 14px; font-weight: 800; color: #0f172a; }
        .mobile-code { font-size: 11px; color: #64748b; margin-top: 3px; }
        .mobile-net { font-size: 13px; font-weight: 800; color: #4338ca; background: #eef2ff; border-radius: 999px; padding: 4px 10px; white-space: nowrap; }
        .mobile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 12px; font-size: 12px; }
        .mobile-grid .k { color: #64748b; }
        .mobile-grid .v { text-align: left; direction: ltr; font-variant-numeric: tabular-nums; color: #0f172a; font-weight: 700; }

        @media print { .fi-page-header, form button, .payroll-actions, .report-loading, .pay-status { display: none !important; } .payroll-table-box { max-height: none; box-shadow: none; } }
        @media (max-width: 900px) {
            .payroll-summary { grid-template-columns: 1fr; }
            .payroll-table-box { display: none; }
            .mobile-cards { display: grid; }
            .payroll-card .value { font-size: 20px; }
        }
        @media (max-width: 640px) { .payroll-actions .fi-btn { width: 100%; justify-content: center; } }
    </style>

    <div class="payroll-wrap">
        <form wire:submit="calculate" style="display: grid; gap: 16px;">
            {{ $this->form }}

            <div class="payroll-actions">
                <x-filament::button type="submit" class="rb-primary" icon="heroicon-m-calculator">
                    حساب المرتبات
                </x-filament::button>
            </div>

            <div class="report-loading" wire:loading.block wire:target="calculate">
                <div class="bar"></div>
                <div class="txt">جاري تحميل التقرير...</div>
            </div>
        </form>

        @if ($run)
            @include('filament.partials.payroll-approval')

            <div class="payroll-summary">
                <div class="payroll-card">
                    <div class="label">إجمالي المستحقات</div>
                    <div class="value">{{ number_format((float) $run->gross_total, 2) }} EGP</div>
                </div>
                <div class="payroll-card deduct">
                    <div class="label">إجمالي الخصومات</div>
                    <div class="value">{{ number_format((float) $run->deductions_total, 2) }} EGP</div>
                </div>
                <div class="payroll-card net">
                    <div class="label">صافي الصرف</div>
                    <div class="value">{{ number_format((float) $run->net_total, 2) }} EGP</div>
                </div>
            </div>

            <div class="payroll-meta">
                <div class="payroll-chip">عدد الموظفين: {{ $run->items->count() }}</div>
            </div>

            <div class="payroll-table-box">
                <table class="payroll-table">
                    <colgroup>
                        <col class="col-code">
                        <col class="col-name">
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
                            <th class="num">الأساسي</th>
                            <th class="num">مكافأة</th>
                            <th class="num">مكافأة مدفوعة</th>
                            <th class="num">إضافي</th>
                            <th class="num">تأخير</th>
                            <th class="num">غياب</th>
                            <th class="num">خصومات أخرى</th>
                            <th class="num">الصافي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($run->items as $item)
                            @php
                                $otherDeductions = (float) ($item->insurance_deduction + $item->admin_deduction + $item->cl_deduction + $item->loan_deduction + $item->early_leave_deduction);
                            @endphp
                            <tr>
                                <td>{{ $item->employee->employee_code }}</td>
                                <td style="font-weight: 700;">{{ $item->employee->name }}</td>
                                <td class="num">{{ number_format((float) $item->base_salary, 2) }}</td>
                                <td class="num"><span class="plus">{{ number_format((float) $item->bonus, 2) }}</span></td>
                                <td class="num"><span style="color:#0f766e;font-weight:700;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</span></td>
                                <td class="num"><span class="plus">{{ number_format((float) $item->overtime_pay, 2) }}</span></td>
                                <td class="num"><span class="minus">{{ number_format((float) $item->delay_deduction, 2) }}</span></td>
                                <td class="num"><span class="minus">{{ number_format((float) $item->absence_deduction, 2) }}</span></td>
                                <td class="num"><span class="minus">{{ number_format($otherDeductions, 2) }}</span></td>
                                <td class="num"><span class="net">{{ number_format((float) $item->net_salary, 2) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mobile-cards">
                @foreach ($run->items as $item)
                    @php
                        $otherDeductions = (float) ($item->insurance_deduction + $item->admin_deduction + $item->cl_deduction + $item->loan_deduction + $item->early_leave_deduction);
                    @endphp
                    <div class="mobile-card">
                        <div class="mobile-head">
                            <div>
                                <div class="mobile-name">{{ $item->employee->name }}</div>
                                <div class="mobile-code">{{ $item->employee->employee_code }}</div>
                            </div>
                            <div class="mobile-net">{{ number_format((float) $item->net_salary, 2) }} EGP</div>
                        </div>
                        <div class="mobile-grid">
                            <div class="k">الأساسي</div><div class="v">{{ number_format((float) $item->base_salary, 2) }}</div>
                            <div class="k">مكافأة</div><div class="v" style="color:#047857;">{{ number_format((float) $item->bonus, 2) }}</div>
                            <div class="k">مكافأة مدفوعة</div><div class="v" style="color:#0f766e;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</div>
                            <div class="k">إضافي</div><div class="v" style="color:#047857;">{{ number_format((float) $item->overtime_pay, 2) }}</div>
                            <div class="k">تأخير</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->delay_deduction, 2) }}</div>
                            <div class="k">غياب</div><div class="v" style="color:#b91c1c;">{{ number_format((float) $item->absence_deduction, 2) }}</div>
                            <div class="k">خصومات أخرى</div><div class="v" style="color:#b91c1c;">{{ number_format($otherDeductions, 2) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
