<x-filament-widgets::widget>
    <style>
        .today-ov { background:#fff; border-radius:18px; box-shadow:0 1px 2px rgba(15,23,42,.05), 0 8px 24px -10px rgba(79,70,229,.18), inset 0 4px 0 #6366f1; padding:20px 18px 18px; }
        .today-ov-title { font-size:18px; font-weight:800; color:#1e293b; }
        .today-ov-sub { font-size:12px; color:#64748b; margin-top:2px; }
        .today-ov-grid { display:grid; gap:12px; grid-template-columns:repeat(5, minmax(0,1fr)); margin-top:14px; }
        .today-ov-card { display:flex; align-items:center; gap:10px; padding:12px 14px; border-radius:16px; transition:transform .15s ease, box-shadow .15s ease; min-width:0; }
        .today-ov-card:hover { transform:translateY(-2px); box-shadow:0 8px 18px -10px rgba(15,23,42,.25); }
        .today-ov-chip { display:flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:12px; flex-shrink:0; background:#fff; }
        .today-ov-value { font-size:24px; font-weight:800; line-height:1.1; color:#0f172a; }
        .today-ov-label { font-size:12px; color:#475569; white-space:nowrap; }
        .today-ov-links { display:flex; flex-wrap:wrap; gap:8px; margin-top:16px; padding-top:14px; border-top:1px solid #eef2f7; }
        .today-ov-link { display:inline-flex; align-items:center; gap:6px; padding:7px 12px; border-radius:12px; background:#f8fafc; box-shadow:0 0 0 1px #e2e8f0; color:#334155; font-size:13px; font-weight:600; text-decoration:none; transition:background .15s ease, box-shadow .15s ease; }
        .today-ov-link:hover { background:#eef2ff; box-shadow:0 0 0 1px #c7d2fe; color:#4338ca; }
        .today-ov-badge { padding:0 7px; border-radius:999px; background:#e0e7ff; color:#4338ca; font-size:11px; font-weight:700; }
        .dark .today-ov { background:rgba(30,41,59,.9); box-shadow:0 8px 24px -10px rgba(0,0,0,.5), inset 0 4px 0 #818cf8; }
        .dark .today-ov-title, .dark .today-ov-value { color:#f1f5f9; }
        .dark .today-ov-sub, .dark .today-ov-label { color:#94a3b8; }
        .dark .today-ov-chip { background:rgba(15,23,42,.5); }
        .dark .today-ov-links { border-top-color:rgba(148,163,184,.2); }
        .dark .today-ov-link { background:rgba(15,23,42,.5); box-shadow:0 0 0 1px rgba(148,163,184,.25); color:#cbd5e1; }
        @media (max-width:1100px) { .today-ov-grid { grid-template-columns:repeat(3, minmax(0,1fr)); } }
        @media (max-width:640px) {
            .today-ov { border-radius:16px; padding:16px 12px 14px; }
            .today-ov-title { font-size:16px; }
            .today-ov-grid { grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px; }
            .today-ov-card { padding:10px; gap:8px; border-radius:14px; }
            .today-ov-chip { width:34px; height:34px; border-radius:10px; }
            .today-ov-value { font-size:20px; }
            .today-ov-label { font-size:11px; }
            .today-ov-link { flex:1 1 calc(50% - 8px); justify-content:center; }
        }
    </style>

    <div class="today-ov">
        <div class="today-ov-title">أهلاً{{ $userName ? '، ' . $userName : '' }}</div>
        <div class="today-ov-sub">ملخص حضور اليوم · {{ $dateLabel }}@if (! is_null($activeEmployees)) · {{ number_format($activeEmployees) }} موظف نشط @endif</div>

        <div class="today-ov-grid">
            @foreach ($cards as $card)
                <div class="today-ov-card" style="background:rgba({{ $card['color'] }}, .09);">
                    <div class="today-ov-chip" style="color:rgb({{ $card['color'] }}); box-shadow:0 0 0 1px rgba({{ $card['color'] }}, .18);">
                        <x-filament::icon :icon="$card['icon']" style="width:22px; height:22px;" />
                    </div>
                    <div style="min-width:0;">
                        <div class="today-ov-value">{{ number_format($card['value']) }}</div>
                        <div class="today-ov-label">{{ $card['label'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        @if (count($shortcuts))
            <div class="today-ov-links">
                @foreach ($shortcuts as $shortcut)
                    <a href="{{ $shortcut['url'] }}" class="today-ov-link">
                        <x-filament::icon :icon="$shortcut['icon']" style="width:16px; height:16px;" />
                        {{ $shortcut['label'] }}
                        @if (! empty($shortcut['badge']))
                            <span class="today-ov-badge">{{ $shortcut['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>

