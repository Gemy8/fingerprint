<x-filament-panels::page>
    <style>
        .imp-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 1.5rem 1.25rem 1.25rem;
            box-shadow: 0 1px 2px rgba(15,23,42,.05), 0 8px 24px -12px rgba(129,140,248,.28), inset 0 4px 0 #818cf8;
        }
        .imp-card--green { box-shadow: 0 1px 2px rgba(15,23,42,.05), 0 8px 24px -12px rgba(107,191,154,.35), inset 0 4px 0 #6bbf9a; }
        .imp-card-title { display:flex; align-items:center; gap:.6rem; margin-bottom:1rem; }
        .imp-card-icon { width:2.5rem; height:2.5rem; padding:9px; border-radius:12px; background:#eef2ff; color:#4f46e5; flex-shrink:0; }
        .imp-card-title h2 { margin:0; font-size:1rem; font-weight:700; color:#1e293b; }
        .imp-card-title p { margin:2px 0 0; font-size:.8rem; color:#64748b; }
        .imp-card .fi-input-wrp { border-radius:12px; background:#f8fafc; box-shadow:0 0 0 1px #e2e8f0; }
        .imp-card .fi-input-wrp:focus-within { background:#ffffff; box-shadow:0 0 0 2px #6366f1; }
        .imp-card .fi-fo-field-label-content { font-weight:600; color:#475569; }
        .imp-card .fi-btn { border-radius:12px !important; font-weight:600; transition:background .15s, box-shadow .15s; }
        .imp-card .rb-primary { background:#6366f1 !important; color:#fff !important; box-shadow:0 4px 12px rgba(99,102,241,.28) !important; }
        .imp-card .rb-primary:hover { background:#4f46e5 !important; }
        .imp-card .rb-ghost { background:#fff !important; color:#475569 !important; box-shadow:inset 0 0 0 1px #e2e8f0 !important; }
        .imp-card .rb-ghost:hover { background:#f8fafc !important; }
        .imp-card .rb-green { background:#ecfdf5 !important; color:#047857 !important; box-shadow:inset 0 0 0 1px #a7f3d0 !important; }
        .imp-card .rb-green:hover { background:#d1fae5 !important; }
        .imp-actions { margin-top:18px; padding-top:16px; border-top:1px solid #eef0f6; }
        .imp-success-title { font-size:.95rem; font-weight:700; color:#2f7d5b; }
        .imp-success-text { margin-top:4px; font-size:.85rem; color:#64748b; }

        .import-preview-shell { margin-top: 1.5rem; }
        .import-preview-head {
            border-radius: 18px;
            padding: 1.5rem 1.25rem 1.25rem;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(15,23,42,.05), 0 8px 24px -12px rgba(227,181,110,.35), inset 0 4px 0 #e3b56e;
        }
        .import-preview-badge {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .3rem .8rem; border-radius: 999px;
            font-size: .75rem; font-weight: 700; color: #9a6b1f; background: #fbf5e9;
        }
        .import-preview-title { margin: .65rem 0 0; font-size: 1.05rem; font-weight: 700; color: #1e293b; }
        .import-preview-text { margin-top: .9rem; color: #64748b; font-size: .88rem; line-height: 1.7; }
        .import-preview-counter {
            min-width: 150px; padding: .85rem 1rem; border-radius: 14px;
            background: #eef2ff; text-align: center;
        }
        .import-preview-counter--green { background: #edf8f2; }
        .import-preview-counter--blue { background: #eef6fa; }
        .import-preview-counter--amber { background: #fbf5e9; }
        .import-preview-counter-label { font-size: .75rem; font-weight: 600; color: #64748b; }
        .import-preview-counter-value { margin-top: .3rem; font-size: 1.7rem; font-weight: 800; color: #0f172a; letter-spacing: -.01em; }

        .employee-conflict-card {
            overflow: hidden; border-radius: 18px; background: #ffffff;
            box-shadow: 0 1px 2px rgba(15,23,42,.05), 0 8px 24px -12px rgba(114,169,200,.35), inset 0 4px 0 #72a9c8;
            padding-top: 4px;
        }
        .employee-conflict-card__head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
            padding: .75rem 1rem; margin: .5rem .5rem .75rem; border-radius: 14px; background: #eef6fa;
        }
        .employee-conflict-card__name { font-size: 1rem; font-weight: 700; color: #1e293b; }
        .employee-conflict-card__code { margin-top: .25rem; font-size: .82rem; color: #64748b; }
        .employee-conflict-card__meta { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
        .employee-conflict-pill {
            display: inline-flex; align-items: center; padding: .3rem .75rem; border-radius: 999px;
            background: #ffffff; color: #3f7a9b; font-size: .78rem; font-weight: 700;
        }
        .employee-conflict-select {
            min-width: 170px; border-radius: 12px; border: none; background: #f8fafc;
            padding: .5rem .75rem; font-size: .85rem; color: #1e293b; box-shadow: 0 0 0 1px #e2e8f0;
        }
        .employee-conflict-select:focus { outline: none; box-shadow: 0 0 0 2px #6366f1; background: #ffffff; }
        .employee-conflict-table-wrap { overflow-x: auto; padding: 0 .5rem .5rem; }
        .employee-conflict-table { width: 100%; border-collapse: collapse; min-width: 760px; }
        .employee-conflict-table thead th {
            padding: .75rem 1rem; background: #f1f5f9; color: #64748b; font-size: .75rem; font-weight: 700; text-align: start;
        }
        .employee-conflict-table tbody td { padding: .8rem 1rem; border-top: 1px solid #f1f5f9; vertical-align: top; color: #334155; font-size: .88rem; }
        .employee-conflict-table tbody tr:hover { background: #f8fafc; }
        .employee-conflict-inner { margin: 0 .5rem .9rem; border-radius: 14px; overflow: hidden; box-shadow: 0 0 0 1px #eef0f6; }
        .employee-conflict-inner table { width: 100%; border-collapse: collapse; min-width: 520px; }
        .employee-conflict-inner thead th { padding: .6rem .9rem; background: #f4f0f8; color: #64748b; font-size: .75rem; font-weight: 700; text-align: start; }
        .employee-conflict-inner tbody td { padding: .65rem .9rem; border-top: 1px solid #f1f5f9; color: #334155; font-size: .85rem; }
        .employee-conflict-inner tbody tr:nth-child(even) { background: #fafbfd; }

        .imp-loading-overlay { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background: rgba(244,245,249,.78); }
        .imp-loading-box {
            min-width: 280px; max-width: 90vw; padding: 24px 28px; border-radius: 18px; background: #ffffff;
            box-shadow: 0 1px 2px rgba(15,23,42,.05), 0 18px 40px -18px rgba(99,102,241,.35), inset 0 4px 0 #818cf8;
            text-align: center; direction: rtl;
        }
        .imp-spinner { width: 38px; height: 38px; margin: 0 auto 12px; border: 4px solid #eef2ff; border-top-color: #6366f1; border-radius: 50%; animation: imp-spin .8s linear infinite; }
        .imp-loading-title { font-size: 15px; font-weight: 700; color: #1e293b; }
        .imp-loading-text { margin-top: 4px; font-size: 12.5px; color: #64748b; }
        .imp-progress { height: 5px; margin-top: 14px; overflow: hidden; border-radius: 999px; background: #eef2ff; }
        .imp-progress-bar { width: 40%; height: 100%; border-radius: 999px; background: #818cf8; animation: imp-slide 1.2s ease-in-out infinite; }
        @keyframes imp-spin { to { transform: rotate(360deg); } }
        @keyframes imp-slide { 0% { transform: translateX(150%); } 100% { transform: translateX(-250%); } }
        @media (max-width: 640px) {
            .imp-actions > div { flex-wrap: wrap !important; white-space: normal !important; }
            .imp-actions .fi-btn { width: 100%; justify-content: center; }
        }
    </style>

    <div wire:loading.flex wire:target="processAttendanceFile, setAllImportDecisions, importDecisions" class="imp-loading-overlay" style="display: none;">
        <div class="imp-loading-box">
            <div class="imp-spinner"></div>
            <div class="imp-loading-title">
                <span wire:loading wire:target="processAttendanceFile">{{ $importPreview ? 'جاري تنفيذ الاستيراد...' : 'جاري رفع الملف ومعالجته...' }}</span>
                <span wire:loading wire:target="setAllImportDecisions, importDecisions">جاري تطبيق الاختيار...</span>
            </div>
            <div class="imp-loading-text">من فضلك انتظر ولا تغلق الصفحة، الملفات الكبيرة تأخذ وقتاً أطول.</div>
            <div class="imp-progress"><div class="imp-progress-bar"></div></div>
        </div>
    </div>

    <form wire:submit="processAttendanceFile">
      <div class="imp-card">
        <div class="imp-card-title">
            <div class="imp-card-icon">
                <x-filament::icon icon="heroicon-o-arrow-up-tray" style="width:100%;height:100%;" />
            </div>
            <div>
                <h2>رفع ملف الحضور</h2>
                <p>ارفع ملف البصمة ثم راجع التعارضات قبل الاعتماد.</p>
            </div>
        </div>

        {{ $this->form }}

        <div class="imp-actions">
            <div class="flex flex-wrap items-center gap-3" style="display: flex; flex-wrap: nowrap; align-items: center; justify-content: flex-start; gap: 8px; white-space: nowrap; overflow-x: auto;">
                <x-filament::button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="processAttendanceFile"
                    icon="{{ $importPreview ? 'heroicon-m-check' : 'heroicon-m-arrow-up-tray' }}"
                    class="inline-flex items-center self-center rb-primary"
                >
                    {{ $importPreview ? 'تنفيذ الاستيراد' : 'رفع الملف' }}
                </x-filament::button>

                @if ($importPreview)
                    <x-filament::button
                        type="button"
                        wire:click="setAllImportDecisions('keep_old')"
                        wire:loading.attr="disabled"
                        wire:target="setAllImportDecisions"
                        class="inline-flex items-center self-center rb-ghost"
                    >
                        الاحتفاظ بالقديم
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        wire:click="setAllImportDecisions('use_new')"
                        wire:loading.attr="disabled"
                        wire:target="setAllImportDecisions"
                        class="inline-flex items-center self-center rb-green"
                    >
                        اعتماد الجديد
                    </x-filament::button>
                @endif
            </div>
        </div>
      </div>
    </form>

    @if ($lastImportSummary)
        <div class="imp-card imp-card--green" style="margin-top:1.5rem;">
            <div class="imp-success-title">
                تم رفع الملف بنجاح.
            </div>
            <div class="imp-success-text">
                تم استيراد {{ $lastImportSummary['logs'] ?? 0 }} بصمة ومراجعة {{ $lastImportSummary['days'] ?? 0 }} يوم.
            </div>
        </div>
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
                    <div class="import-preview-counter import-preview-counter--green">
                        <div class="import-preview-counter-label">البصمات المعالجة</div>
                        <div class="import-preview-counter-value">{{ $importPreview['summary']['logs'] ?? 0 }}</div>
                    </div>

                    <div class="import-preview-counter import-preview-counter--blue">
                        <div class="import-preview-counter-label">الأيام المقروءة</div>
                        <div class="import-preview-counter-value">{{ $importPreview['summary']['days'] ?? 0 }}</div>
                    </div>

                    <div class="import-preview-counter import-preview-counter--amber">
                        <div class="import-preview-counter-label">السجلات المختلفة</div>
                        <div class="import-preview-counter-value">{{ count($importPreview['conflicts']) }}</div>
                    </div>
                </div>

                @php
                    $replacement = $importPreview['replacement'] ?? ['attendance_rows' => 0, 'punch_rows' => 0];
                    $previewDates = $importPreview['dates'] ?? [];
                    $willReplace = (bool) ($importPreview['replace'] ?? true);
                @endphp

                <div class="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm leading-7 text-amber-900">
                    <p class="font-bold">
                        @if ($willReplace)
                            هيتم استبدال {{ $replacement['attendance_rows'] }} صف حضور و {{ $replacement['punch_rows'] }} بصمة محفوظة.
                        @else
                            وضع الإضافة فقط: مش هيتم حذف أي صف موجود، والبصمات الجديدة هتتضاف.
                        @endif
                    </p>

                    <p>
                        الأيام اللي هتتأثر: {{ $previewDates === [] ? '—' : implode('، ', $previewDates) }}
                    </p>

                    <p class="font-bold">
                        اضغط «تنفيذ الاستيراد» للتأكيد، أو ارفع ملف تاني لتغيير الاختيار.
                    </p>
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
                                                <span class="employee-conflict-pill" style="background:#f4f0f8;color:#6b5a8e;">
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


