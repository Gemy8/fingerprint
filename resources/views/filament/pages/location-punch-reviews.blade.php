<x-filament-panels::page>
    <style>
        .lp-head { padding: 1.1rem 1.25rem; background: #fff; border: 0; border-top: 4px solid #6366f1; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); }
        .lp-title { font-weight: 700; color: #0f172a; }
        .lp-sub { margin: .35rem 0 0; color: #64748b; font-size: .85rem; max-width: 46rem; }
        .lp-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; margin-top: 1rem; }
        .lp-stat { padding: .8rem 1rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; }
        .lp-stat span { display: block; color: #64748b; font-size: .78rem; }
        .lp-stat strong { display: block; margin-top: .2rem; color: #0f172a; font-size: 1.3rem; }
        .lp-card { margin-top: 1rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .lp-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .9rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .lp-card-title { font-weight: 700; color: #0f172a; }
        .lp-table-wrap { overflow-x: auto; }
        .lp-table { width: 100%; min-width: 860px; border-collapse: collapse; font-size: .85rem; }
        .lp-table th { padding: .7rem .9rem; text-align: start; color: #312e81; background: #eef2ff; font-size: .77rem; border-bottom: 1px solid #e2e8f0; }
        .lp-table td { padding: .7rem .9rem; border-top: 1px solid #f1f5f9; color: #0f172a; vertical-align: middle; }
        .lp-table tr:nth-child(even) td { background: #fafafa; }
        .lp-reason { color: #b45309; font-size: .8rem; }
        .lp-actions { display: flex; flex-wrap: wrap; gap: .35rem; }
        .lp-btn { padding: .32rem .7rem; font-family: inherit; font-size: .76rem; font-weight: 700; border-radius: 8px; border: 1px solid transparent; cursor: pointer; }
        .lp-btn.ok { color: #0f766e; background: #ecfdf5; border-color: #a7f3d0; }
        .lp-btn.ok:hover { background: #d1fae5; }
        .lp-btn.no { color: #b91c1c; background: #fef2f2; border-color: #fecaca; }
        .lp-btn.no:hover { background: #fee2e2; }
        .lp-badge { display: inline-block; padding: .1rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; white-space: nowrap; }
        .lp-badge.warn { background: #fffbeb; color: #b45309; }
        .lp-badge.ok { background: #ecfdf5; color: #0f766e; }
        .lp-badge.danger { background: #fef2f2; color: #b91c1c; }
        .lp-empty { padding: 1.2rem 1rem; color: #64748b; font-size: .88rem; }
        @media (max-width: 640px) { .lp-stats { grid-template-columns: 1fr; } }
    </style>

    <div class="lp-head">
        <div class="lp-title">مراجعة بصمات الموقع</div>
        <p class="lp-sub">
            البصمات المشكوك فيها (دقة موقع ضعيفة أو خارج النطاق) لا تُحتسب في الحضور ولا في المرتب قبل الاعتماد.
            الاعتماد يضيف البصمة لبصمات اليوم ويعيد حساب الحضور.
        </p>

        <div class="lp-stats">
            <div class="lp-stat"><span>بانتظار المراجعة</span><strong>{{ count($pending) }}</strong></div>
            <div class="lp-stat"><span>آخر القرارات</span><strong>{{ count($recent) }}</strong></div>
        </div>
    </div>

    <div class="lp-card">
        <div class="lp-card-head">
            <div class="lp-card-title">بانتظار المراجعة</div>
            @if (count($pending) > 0)
                <x-filament::button wire:click="approveAll" icon="heroicon-m-check" size="sm">
                    اعتماد الكل
                </x-filament::button>
            @endif
        </div>

        @if (count($pending) === 0)
            <div class="lp-empty">لا توجد بصمات بانتظار المراجعة.</div>
        @else
            <div class="lp-table-wrap">
                <table class="lp-table">
                    <thead>
                        <tr>
                            <th>الموظف</th>
                            <th>الكود</th>
                            <th>الوقت</th>
                            <th>النوع</th>
                            <th>الموقع</th>
                            <th>المسافة</th>
                            <th>الدقة</th>
                            <th>سبب الإيقاف</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $row)
                            <tr>
                                <td>{{ $row['employee'] }}</td>
                                <td>{{ $row['code'] }}</td>
                                <td>{{ $row['time'] }}</td>
                                <td>{{ $row['direction'] }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td>{{ $row['distance'] }}</td>
                                <td>{{ $row['accuracy'] }}</td>
                                <td class="lp-reason">{{ $row['reason'] }}</td>
                                <td>
                                    <div class="lp-actions">
                                        <button type="button" class="lp-btn ok" wire:click="approve({{ $row['id'] }})">اعتماد</button>
                                        <button type="button" class="lp-btn no" wire:click="reject({{ $row['id'] }})">رفض</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="lp-card">
        <div class="lp-card-head">
            <div class="lp-card-title">آخر القرارات</div>
        </div>

        @if (count($recent) === 0)
            <div class="lp-empty">لا توجد قرارات سابقة.</div>
        @else
            <div class="lp-table-wrap">
                <table class="lp-table">
                    <thead>
                        <tr>
                            <th>الموظف</th>
                            <th>الوقت</th>
                            <th>النوع</th>
                            <th>الموقع</th>
                            <th>الحالة</th>
                            <th>بواسطة</th>
                            <th>وقت المراجعة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $row)
                            <tr>
                                <td>{{ $row['employee'] }}</td>
                                <td>{{ $row['time'] }}</td>
                                <td>{{ $row['direction'] }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td>
                                    <span class="lp-badge {{ $row['status'] === 'approved' ? 'ok' : 'danger' }}">
                                        {{ $row['status'] === 'approved' ? 'معتمدة' : 'مرفوضة' }}
                                    </span>
                                </td>
                                <td>{{ $row['reviewer'] }}</td>
                                <td>{{ $row['reviewed_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
