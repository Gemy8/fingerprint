<x-filament-panels::page>
    <style>
        .import-preview-shell {
            margin-top: 1.5rem;
        }

        .import-preview-head {
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 18px;
            padding: 1.25rem;
            background: linear-gradient(135deg, rgba(248, 250, 252, 0.98), rgba(255, 255, 255, 1) 52%, rgba(239, 246, 255, 0.98));
            box-shadow: 0 14px 30px -24px rgba(15, 23, 42, 0.25);
        }

        .import-preview-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .3rem .8rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 700;
            color: #1d4ed8;
            background: rgba(219, 234, 254, .9);
        }

        .import-preview-title {
            margin: .65rem 0 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
        }

        .import-preview-text {
            margin-top: .5rem;
            color: #475569;
            font-size: .92rem;
            line-height: 1.7;
        }

        .import-preview-counter {
            min-width: 150px;
            padding: .85rem 1rem;
            border-radius: 16px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            background: #fff;
            text-align: center;
        }

        .import-preview-counter-label {
            font-size: .72rem;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #64748b;
        }

        .import-preview-counter-value {
            margin-top: .3rem;
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
        }

        .employee-conflict-card {
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 12px 28px -24px rgba(15, 23, 42, 0.35);
        }

        .employee-conflict-card__head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid rgba(226, 232, 240, 0.95);
        }

        .employee-conflict-card__name {
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
        }

        .employee-conflict-card__code {
            margin-top: .25rem;
            font-size: .85rem;
            color: #64748b;
        }

        .employee-conflict-card__meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .75rem;
        }

        .employee-conflict-pill {
            display: inline-flex;
            align-items: center;
            padding: .35rem .75rem;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: .78rem;
            font-weight: 700;
        }

        .employee-conflict-select {
            min-width: 190px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: #fff;
            padding: .55rem .75rem;
            font-size: .88rem;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        }

        .employee-conflict-table-wrap {
            overflow-x: auto;
        }

        .employee-conflict-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
        }

        .employee-conflict-table thead th {
            padding: .85rem 1rem;
            background: #f8fafc;
            color: #64748b;
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            text-align: start;
            border-bottom: 1px solid rgba(226, 232, 240, 0.95);
        }

        .employee-conflict-table tbody td {
            padding: .9rem 1rem;
            border-top: 1px solid rgba(241, 245, 249, 1);
            vertical-align: top;
        }

        .employee-conflict-table tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .employee-conflict-inner {
            margin: 0 .9rem .9rem;
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 16px;
            overflow: hidden;
        }

        .employee-conflict-inner table {
            width: 100%;
            border-collapse: collapse;
            min-width: 520px;
        }

        .employee-conflict-inner thead th {
            padding: .7rem .9rem;
            background: #f8fafc;
            color: #64748b;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .04em;
            text-align: start;
        }

        .employee-conflict-inner tbody td {
            padding: .72rem .9rem;
            border-top: 1px solid rgba(241, 245, 249, 1);
        }

        .employee-conflict-inner tbody tr:nth-child(even) {
            background: #fafafa;
        }
    </style>

    <form wire:submit="processAttendanceFile" class="space-y-6">
        {{ $this->form }}

        <div class="border-t border-gray-200 pt-6 dark:border-gray-700" style="margin-top: 18px !important;">
            <div class="flex flex-wrap items-center gap-3" style="display: flex; flex-wrap: nowrap; align-items: center; justify-content: flex-start; gap: 8px; white-space: nowrap; overflow-x: auto;">
                <x-filament::button
                    type="submit"
                    icon="{{ $importPreview ? 'heroicon-m-check' : 'heroicon-m-arrow-up-tray' }}"
                    class="inline-flex items-center self-center"
                >
                    {{ $importPreview ? 'تنفيذ الاستيراد' : 'رفع الملف' }}
                </x-filament::button>

                @if ($importPreview)
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="setAllImportDecisions('keep_old')"
                        class="inline-flex items-center self-center"
                    >
                        الاحتفاظ بالقديم
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="warning"
                        wire:click="setAllImportDecisions('use_new')"
                        class="inline-flex items-center self-center"
                    >
                        اعتماد الجديد
                    </x-filament::button>
                @endif
            </div>
        </div>
    </form>

    @if ($lastImportSummary)
        <x-filament::section class="mt-6">
            <div class="text-sm font-semibold text-success-700 dark:text-success-400">
                تم رفع الملف بنجاح.
            </div>
            <div class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                تم استيراد {{ $lastImportSummary['logs'] ?? 0 }} بصمة ومراجعة {{ $lastImportSummary['days'] ?? 0 }} يوم.
            </div>
        </x-filament::section>
    @endif

    @if ($importPreview)
        @php
            $groupedConflicts = collect($importPreview['conflicts'])->groupBy(fn (array $conflict): string => $conflict['employee_name'] . '|' . $conflict['employee_code']);
        @endphp

        <div class="import-preview-shell">
            <div class="import-preview-head">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="import-preview-badge">التعارضات المكتشفة</div>
                        <h2 class="import-preview-title">راجع بيانات كل موظف قبل الاعتماد</h2>
                        <!-- <p class="import-preview-text">
                            لكل موظف جدول مستقل يوضح السجلات المختلفة بين الملف القديم والجديد، مع إمكانية اختيار قرار جماعي أو قرار خاص بكل سجل.
                        </p> -->
                    </div>

                    <div class="import-preview-counter">
                        <div class="import-preview-counter-label">عدد الموظفين المتعارضين</div>
                        <div class="import-preview-counter-value">{{ $groupedConflicts->count() }}</div>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="import-preview-counter">
                        <div class="import-preview-counter-label">البصمات المعالجة</div>
                        <div class="import-preview-counter-value">{{ $importPreview['summary']['logs'] ?? 0 }}</div>
                    </div>

                    <div class="import-preview-counter">
                        <div class="import-preview-counter-label">الأيام المقروءة</div>
                        <div class="import-preview-counter-value">{{ $importPreview['summary']['days'] ?? 0 }}</div>
                    </div>

                    <div class="import-preview-counter">
                        <div class="import-preview-counter-label">السجلات المختلفة</div>
                        <div class="import-preview-counter-value">{{ count($importPreview['conflicts']) }}</div>
                    </div>
                </div>

                <p class="import-preview-text">
                    تمت معالجة {{ $importPreview['summary']['logs'] ?? 0 }} بصمة على {{ $importPreview['summary']['days'] ?? 0 }} يوم.
                    راجع السجلات المختلفة ثم اختر الاحتفاظ بالقديم أو اعتماد الجديد.
                </p>
            </div>

            <div class="mt-6 space-y-6">
                @foreach ($groupedConflicts as $employeeConflicts)
                    @php
                        $firstConflict = $employeeConflicts->first();
                    @endphp

                    <section class="employee-conflict-card">
                        <header class="employee-conflict-card__head">
                            <div>
                                <div class="employee-conflict-card__name">{{ $firstConflict['employee_name'] }}</div>
                                <div class="employee-conflict-card__code">الكود: {{ $firstConflict['employee_code'] }}</div>
                            </div>

                            <div class="employee-conflict-card__meta">
                                <span class="employee-conflict-pill">{{ $employeeConflicts->count() }} تعارض</span>
                                <!-- <select
                                    wire:model.live="importDecisions.{{ $firstConflict['key'] }}"
                                    class="employee-conflict-select"
                                >
                                    <option value="keep_old">الاحتفاظ بالقديم</option>
                                    <option value="use_new">اعتماد الجديد</option>
                                </select> -->
                            </div>
                        </header>

                        <div class="employee-conflict-table-wrap">
                            <table class="employee-conflict-table">
                                <thead>
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>عدد الحقول المتغيرة</th>
                                        <th>قرار السجل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($employeeConflicts as $conflict)
                                        <tr>
                                            <td>{{ $conflict['work_date'] }}</td>
                                            <td>
                                                <span class="employee-conflict-pill" style="background:#f1f5f9;color:#334155;">
                                                    {{ count($conflict['changes']) }}
                                                </span>
                                            </td>
                                            <td>
                                                <select
                                                    wire:model.live="importDecisions.{{ $conflict['key'] }}"
                                                    class="employee-conflict-select"
                                                >
                                                    <option value="keep_old">الاحتفاظ بالقديم</option>
                                                    <option value="use_new">اعتماد الجديد</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" style="padding: 0;">
                                                <div class="employee-conflict-inner">
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <th>الحقل</th>
                                                                <th>القديم</th>
                                                                <th>الجديد</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($conflict['changes'] as $field => $change)
                                                                <tr>
                                                                    <td>{{ $field }}</td>
                                                                    <td>{{ $change['old'] ?? '—' }}</td>
                                                                    <td>{{ $change['new'] ?? '—' }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-panels::page>
