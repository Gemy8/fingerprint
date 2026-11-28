<x-filament-widgets::widget>
    <style>
        .sub-cards{display:grid;gap:14px;grid-template-columns:repeat(4,minmax(0,1fr));}
        .sub-card{position:relative;overflow:hidden;background:#fff;border:1px solid #e8eaf2;border-radius:16px;padding:16px 16px 16px 16px;box-shadow:0 1px 2px rgba(30,41,90,.04),0 6px 18px rgba(30,41,90,.05);display:flex;align-items:center;gap:12px;min-width:0;transition:transform .15s ease,box-shadow .15s ease;}
        .sub-card:hover{transform:translateY(-2px);box-shadow:0 2px 4px rgba(30,41,90,.05),0 12px 26px rgba(30,41,90,.09);}
        .sub-card::before{content:"";position:absolute;inset-block:0;inset-inline-start:0;width:4px;background:var(--c);}
        .sub-icon{flex:0 0 auto;width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--bg);color:var(--c);}
        .sub-icon svg{width:22px;height:22px;}
        .sub-body{min-width:0;flex:1;}
        .sub-label{font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;line-height:1.4;}
        .sub-value{font-size:20px;font-weight:800;color:#1f2937;line-height:1.3;overflow-wrap:anywhere;}
        .sub-value small{font-size:12px;font-weight:700;color:#6b7280;margin-inline-start:4px;}
        .sub-plan{--c:#6366f1;--bg:#eef0ff;}
        .sub-end{--c:#f59e0b;--bg:#fff4dc;}
        .sub-limit{--c:#0d9488;--bg:#dff6f2;}
        .sub-price{--c:#10b981;--bg:#def7ec;}
        .dark .sub-card{background:#1f2937;border-color:#374151;box-shadow:none;}
        .dark .sub-label{color:#9ca3af;}
        .dark .sub-value{color:#f3f4f6;}
        .dark .sub-value small{color:#9ca3af;}
        .dark .sub-icon{background:rgba(255,255,255,.07);}
        @media (max-width:1024px){.sub-cards{grid-template-columns:repeat(2,minmax(0,1fr));}}
        @media (max-width:640px){
            .sub-cards{gap:10px;}
            .sub-card{padding:12px;gap:10px;border-radius:14px;}
            .sub-icon{width:36px;height:36px;border-radius:10px;}
            .sub-icon svg{width:18px;height:18px;}
            .sub-label{font-size:11px;}
            .sub-value{font-size:16px;}
        }
        @media (max-width:360px){.sub-cards{grid-template-columns:minmax(0,1fr);}}
    </style>

    <div class="sub-cards">
        <div class="sub-card sub-plan">
            <div class="sub-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.3 6.8 19.1l1-5.8L3.5 9.2l5.9-.9L12 3z"/></svg>
            </div>
            <div class="sub-body">
                <div class="sub-label">الخطة الحالية</div>
                <div class="sub-value">{{ $summary['plan_name'] }}</div>
            </div>
        </div>

        <div class="sub-card sub-end">
            <div class="sub-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="3"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>
            </div>
            <div class="sub-body">
                <div class="sub-label">نهاية الاشتراك</div>
                <div class="sub-value">{{ $summary['subscription_end'] }}</div>
            </div>
        </div>

        <div class="sub-card sub-limit">
            <div class="sub-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><path d="M16 5.2a3 3 0 010 5.6M18 14c1.8.7 3 2.3 3 5"/></svg>
            </div>
            <div class="sub-body">
                <div class="sub-label">حد الموظفين</div>
                <div class="sub-value">{{ $summary['employee_limit'] }}</div>
            </div>
        </div>

        <div class="sub-card sub-price">
            <div class="sub-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="3"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/></svg>
            </div>
            <div class="sub-body">
                <div class="sub-label">قيمة الخطة بعد الخصم</div>
                <div class="sub-value">{{ number_format(max(0, $summary['price'] - $summary['discount']), 2) }}<small>EGP</small></div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
