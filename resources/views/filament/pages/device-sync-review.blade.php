<x-filament-panels::page>
    <style>
        .sync-review-head { border: 1px solid #dbe4ef; border-radius: 12px; padding: 1.25rem; background: #f8fafc; }
        .sync-review-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin-top: 1rem; }
        .sync-review-stat { padding: .85rem 1rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; }
        .sync-review-stat span { display: block; color: #64748b; font-size: .8rem; }
        .sync-review-stat strong { display: block; margin-top: .25rem; color: #0f172a; font-size: 1.35rem; }
        .sync-review-card { overflow: hidden; border: 1px solid #dbe4ef; border-radius: 12px; background: #fff; }
        .sync-review-card + .sync-review-card { margin-top: 1rem; }
        .sync-review-card-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .9rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .sync-review-name { color: #0f172a; font-weight: 700; }
        .sync-review-code { margin-top: .2rem; color: #64748b; font-size: .82rem; }
        .sync-review-table-wrap { overflow-x: auto; }
        .sync-review-table { width: 100%; min-width: 720px; border-collapse: collapse; }
        .sync-review-table th { padding: .75rem 1rem; text-align: start; color: #64748b; font-size: .76rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .sync-review-table td { padding: .8rem 1rem; vertical-align: top; border-top: 1px solid #f1f5f9; }
        .sync-review-table tr:nth-child(even) { background: #fafafa; }
        .sync-review-select { min-width: 170px; padding: .48rem .65rem; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; }
        .sync-review-changes { margin: .75rem 1rem 1rem; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px; }
        .sync-review-changes table { width: 100%; min-width: 500px; border-collapse: collapse; }
        .sync-review-changes th, .sync-review-changes td { padding: .65rem .8rem; text-align: start; border-top: 1px solid #f1f5f9; }
        .sync-review-changes th { color: #64748b; font-size: .75rem; background: #f8fafc; }
        @media (max-width: 640px) { .sync-review-stats { grid-template-columns: 1fr; } }
    </style>

    <div class="sync-review-head">
        @if (count($conflicts))
            <div class="text-base font-bold text-gray-950 dark:text-white">تم العثور على تعديلات في بصمات الحضور</div>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">راجع بصمة الدخول والخروج القديمة والجديدة، ثم اختر ما تريد الاحتفاظ به قبل تنفيذ المزامنة.</p>
        @else
            <div class="text-base font-bold text-gray-950 dark:text-white">لا توجد تعديلات على سجلات الحضور الحالية</div>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">يمكن تنفيذ المزامنة لإضافة السجلات الجديدة وإعادة احتساب الحضور.</p>
        @endif

        <div class="sync-review-stats">
            <div class="sync-review-stat"><span>البصمات المقروءة</span><strong>{{ $summary['logs'] ?? 0 }}</strong></div>
            <div class="sync-review-stat"><span>الأيام المعالَجة</span><strong>{{ $summary['days'] ?? 0 }}</strong></div>
            <div class="sync-review-stat"><span>السجلات المتعارضة</span><strong>{{ $summary['conflicts'] ?? 0 }}</strong></div>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-3">
            <x-filament::button wire:click="applySync" icon="heroicon-m-check">تنفيذ المزامنة</x-filament::button>
            @if (count($conflicts))
                <x-filament::button color="gray" wire:click="setAllDecisions('keep_old')">الاحتفاظ بالقديم للكل</x-filament::button>
                <x-filament::button color="warning" wire:click="setAllDecisions('use_new')">اعتماد الجديد للكل</x-filament::button>
            @endif
        </div>
    </div>

    @foreach (collect($conflicts)->groupBy(fn (array $conflict) => $conflict['employee_name'] . '|' . $conflict['employee_code']) as $employeeConflicts)
        @php($first = $employeeConflicts->first())
        <section class="sync-review-card mt-6">
            <header class="sync-review-card-head">
                <div>
                    <div class="sync-review-name">{{ $first['employee_name'] }}</div>
                    <div class="sync-review-code">كود الموظف: {{ $first['employee_code'] }}</div>
                </div>
                <span class="text-sm font-semibold text-primary-700 dark:text-primary-400">{{ $employeeConflicts->count() }} تعارض</span>
            </header>
            <div class="sync-review-table-wrap">
                <table class="sync-review-table">
                    <thead><tr><th>التاريخ</th><th>عدد التغييرات</th><th>القرار</th></tr></thead>
                    <tbody>
                        @foreach ($employeeConflicts as $conflict)
                            <tr>
                                <td>{{ $conflict['work_date'] }}</td>
                                <td>{{ count($conflict['changes']) }}</td>
                                <td>
                                    <select wire:model.live="decisions.{{ $conflict['key'] }}" class="sync-review-select">
                                        <option value="keep_old">الاحتفاظ بالقديم</option>
                                        <option value="use_new">اعتماد الجديد</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3" class="p-0">
                                    <div class="sync-review-changes">
                                        <table>
                                            <thead><tr><th>الحقل</th><th>البيانات القديمة</th><th>بيانات الجهاز الجديدة</th></tr></thead>
                                            <tbody>
                                                @foreach ($conflict['changes'] as $field => $change)
                                                    <tr><td>{{ $this->fieldLabel($field) }}</td><td>{{ $change['old'] ?? '—' }}</td><td>{{ $change['new'] ?? '—' }}</td></tr>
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
</x-filament-panels::page>
