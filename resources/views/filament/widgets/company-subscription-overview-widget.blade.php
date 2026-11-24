<x-filament-widgets::widget>
    <div style="display:grid; gap:12px; grid-template-columns:repeat(4,minmax(0,1fr));">
        <div style="background:#fff; color:#0f172a; border:1px solid #e2e8f0; border-radius:12px; padding:14px;">
            <div style="font-size:12px; color:#64748b; margin-bottom:6px;">الخطة الحالية</div>
            <div style="font-size:22px; font-weight:800;">{{ $summary['plan_name'] }}</div>
        </div>
        <div style="background:#fff; color:#0f172a; border:1px solid #e2e8f0; border-radius:12px; padding:14px;">
            <div style="font-size:12px; color:#64748b; margin-bottom:6px;">نهاية الاشتراك</div>
            <div style="font-size:22px; font-weight:800;">{{ $summary['subscription_end'] }}</div>
        </div>
        <div style="background:#fff; color:#0f172a; border:1px solid #e2e8f0; border-radius:12px; padding:14px;">
            <div style="font-size:12px; color:#64748b; margin-bottom:6px;">حد الموظفين</div>
            <div style="font-size:22px; font-weight:800;">{{ $summary['employee_limit'] }}</div>
        </div>
        <div style="background:#fff; color:#0f172a; border:1px solid #e2e8f0; border-radius:12px; padding:14px;">
            <div style="font-size:12px; color:#64748b; margin-bottom:6px;">قيمة الخطة بعد الخصم</div>
            <div style="font-size:22px; font-weight:800;">{{ number_format(max(0, $summary['price'] - $summary['discount']), 2) }} EGP</div>
        </div>
    </div>
</x-filament-widgets::widget>
