<x-filament-panels::page>
    <style>
        .payroll-wrap {
            direction: rtl;
        }
        .payroll-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 16px;
        }
        .payroll-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px;
            background: #ffffff;
        }
        .payroll-card .label {
            color: #6b7280;
            font-size: 12px;
            margin-bottom: 6px;
        }
        .payroll-card .value {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            line-height: 1.2;
        }
        .payroll-card.deduct .value {
            color: #b91c1c;
        }
        .payroll-card.net .value {
            color: #166534;
        }
        .payroll-table-box {
            margin-top: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow-x: auto;
            background: #ffffff;
        }
        .payroll-table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
            font-size: 13px;
            table-layout: fixed;
        }
        .payroll-table col.col-code { width: 90px; }
        .payroll-table col.col-name { width: 230px; }
        .payroll-table col.col-num { width: 115px; }
        .payroll-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-align: right;
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
            box-sizing: border-box;
        }
        .payroll-table tbody td {
            padding: 11px 10px;
            border-bottom: 1px solid #f1f5f9;
            color: #111827;
            white-space: nowrap;
            box-sizing: border-box;
        }
        .payroll-table tbody tr:hover {
            background: #f8fafc;
        }
        .num {
            text-align: center;
            direction: ltr;
            font-variant-numeric: tabular-nums;
        }
        .payroll-table th.num {
            text-align: center;
        }
        .plus {
            color: #166534 !important;
            font-weight: 600;
        }
        .minus {
            color: #b91c1c !important;
            font-weight: 600;
        }
        .net {
            color: #1d4ed8 !important;
            font-size: 14px;
            font-weight: 700;
        }
        .mobile-cards {
            display: none;
            margin-top: 14px;
            gap: 10px;
        }
        .mobile-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #ffffff;
            padding: 12px;
        }
        .mobile-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .mobile-name {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
        }
        .mobile-code {
            font-size: 11px;
            color: #6b7280;
        }
        .mobile-net {
            font-size: 13px;
            font-weight: 700;
            color: #1d4ed8;
        }
        .mobile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 10px;
            font-size: 12px;
        }
        .mobile-grid .k {
            color: #6b7280;
        }
        .mobile-grid .v {
            text-align: left;
            direction: ltr;
            font-variant-numeric: tabular-nums;
            color: #111827;
            font-weight: 600;
        }
        @media (max-width: 900px) {
            .payroll-summary {
                grid-template-columns: 1fr;
            }
            .payroll-table-box {
                display: none;
            }
            .mobile-cards {
                display: grid;
            }
        }
    </style>

    <div class="payroll-wrap">
        <form wire:submit="calculate" style="display: grid; gap: 16px;">
            {{ $this->form }}

            <div>
                <x-filament::button type="submit" icon="heroicon-m-calculator">
                    حساب المرتبات
                </x-filament::button>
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

            <div style="margin-top: 12px; font-size: 13px; color: #6b7280;">
                عدد الموظفين: {{ $run->items->count() }}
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
                            <div class="k">مكافأة</div><div class="v" style="color:#166534;">{{ number_format((float) $item->bonus, 2) }}</div>
                            <div class="k">مكافأة مدفوعة</div><div class="v" style="color:#0f766e;">{{ number_format((float) ($item->paid_bonus_total ?? 0), 2) }}</div>
                            <div class="k">إضافي</div><div class="v" style="color:#166534;">{{ number_format((float) $item->overtime_pay, 2) }}</div>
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

