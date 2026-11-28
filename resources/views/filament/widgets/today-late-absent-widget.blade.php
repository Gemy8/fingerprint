<x-filament-widgets::widget class="fi-wi-table">
    <style>
        .today-la { background:#fff; border-radius:18px; box-shadow:0 1px 2px rgba(15,23,42,.05), 0 8px 24px -10px rgba(244,63,94,.16), inset 0 4px 0 #f43f5e; padding:18px 8px 6px; overflow:hidden; }
        .today-la-head { display:flex; align-items:center; gap:12px; padding:0 14px 12px; }
        .today-la-chip { display:flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:12px; background:#fff1f2; color:#e11d48; flex-shrink:0; }
        .today-la-title { font-size:16px; font-weight:800; color:#1e293b; line-height:1.3; }
        .today-la-sub { font-size:12px; color:#64748b; margin-top:2px; }
        .today-la .fi-ta-ctn, .today-la .fi-ta-content-ctn { background:transparent !important; box-shadow:none !important; border:none !important; --tw-ring-shadow:0 0 #0000 !important; --tw-ring-color:transparent !important; }
        .today-la table thead tr { background:#f8fafc; }
        .today-la table thead th { font-weight:700; color:#475569; white-space:nowrap; }
        .today-la table tbody tr { transition:background .15s ease; }
        .today-la table tbody tr:hover { background:#f8fafc; }
        .today-la .fi-ta-row td { padding-top:2px; padding-bottom:2px; }
        .today-la .fi-badge { border-radius:999px; font-weight:600; }
        .today-la .fi-pagination-records-per-page-select, .today-la .fi-input-wrp { border-radius:10px; }
        .dark .today-la { background:rgba(30,41,59,.9); box-shadow:0 8px 24px -10px rgba(0,0,0,.5), inset 0 4px 0 #fb7185; }
        .dark .today-la-chip { background:rgba(251,113,133,.16); color:#fda4af; }
        .dark .today-la-title { color:#f1f5f9; }
        .dark .today-la-sub { color:#94a3b8; }
        .dark .today-la table thead tr { background:rgba(15,23,42,.5); }
        .dark .today-la table thead th { color:#cbd5e1; }
        .dark .today-la table tbody tr:hover { background:rgba(148,163,184,.08); }
        @media (max-width:640px) {
            .today-la { border-radius:16px; padding:14px 2px 4px; }
            .today-la-head { padding:0 10px 10px; }
            .today-la-chip { width:34px; height:34px; border-radius:10px; }
            .today-la-title { font-size:14px; }
            .today-la table { font-size:13px; }
        }
    </style>

    <div class="today-la">
        <div class="today-la-head">
            <div class="today-la-chip">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" style="width:22px; height:22px;" />
            </div>
            <div>
                <div class="today-la-title">متأخرون وغائبون اليوم</div>
                <div class="today-la-sub">الموظفون المتأخرون أو الغائبون في ورديات اليوم</div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-widgets::widget>
