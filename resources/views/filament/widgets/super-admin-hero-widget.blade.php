<x-filament-widgets::widget>
    @php
        $nearest = $overview['nearest_expiring'];
    @endphp

    <div dir="rtl" style="display: grid; gap: 1rem; padding: 1.4rem; border-radius: 18px; background: linear-gradient(135deg, #0f766e, #2563eb 58%, #7c3aed); color: #fff; box-shadow: 0 22px 55px -32px rgba(37, 99, 235, .7);">
        <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem;">
            <div style="display: grid; gap: .45rem;">
                <div style="font-size: .82rem; font-weight: 700; color: rgba(255,255,255,.78);">لوحة السوبر أدمن</div>
                <h2 style="margin: 0; font-size: 1.75rem; line-height: 1.25; font-weight: 800;">إدارة الشركات والاشتراكات من مكان واحد</h2>
                <p style="margin: 0; max-width: 52rem; color: rgba(255,255,255,.86);">
                    متابعة مباشرة لعدد الشركات المشتركة، الاشتراكات النشطة والمنتهية، الإيراد المتوقع، وأقرب شركة تحتاج تجديد.
                </p>
            </div>

            <div style="min-width: 220px; padding: 1rem; border-radius: 14px; background: rgba(255,255,255,.14); box-shadow: inset 0 0 0 1px rgba(255,255,255,.16);">
                <div style="font-size: .8rem; color: rgba(255,255,255,.78);">أقرب اشتراك للانتهاء</div>
                @if ($nearest)
                    <div style="margin-top: .4rem; font-size: 1.15rem; font-weight: 800;">{{ $nearest['name'] }}</div>
                    <div style="margin-top: .25rem; color: rgba(255,255,255,.86);">{{ $nearest['plan_name'] }} - {{ $nearest['subscription_end'] }}</div>
                    <div style="margin-top: .5rem; font-weight: 700;">
                        {{ $nearest['days_left'] < 0 ? 'منتهي' : (int) $nearest['days_left'] . ' يوم متبقي' }}
                    </div>
                @else
                    <div style="margin-top: .4rem; font-size: 1.05rem; font-weight: 800;">لا توجد اشتراكات نشطة</div>
                @endif
            </div>
        </div>

        <div style="display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
            <div style="padding: .9rem; border-radius: 14px; background: rgba(255,255,255,.13);">
                <div style="font-size: .8rem; color: rgba(255,255,255,.76);">إجمالي الشركات</div>
                <div style="font-size: 1.55rem; font-weight: 800;">{{ number_format($overview['companies_count']) }}</div>
            </div>
            <div style="padding: .9rem; border-radius: 14px; background: rgba(255,255,255,.13);">
                <div style="font-size: .8rem; color: rgba(255,255,255,.76);">الشركات المشتركة</div>
                <div style="font-size: 1.55rem; font-weight: 800;">{{ number_format($overview['subscribed_companies_count']) }}</div>
            </div>
            <div style="padding: .9rem; border-radius: 14px; background: rgba(255,255,255,.13);">
                <div style="font-size: .8rem; color: rgba(255,255,255,.76);">الشركات النشطة</div>
                <div style="font-size: 1.55rem; font-weight: 800;">{{ number_format($overview['active_companies_count']) }}</div>
            </div>
            <div style="padding: .9rem; border-radius: 14px; background: rgba(255,255,255,.13);">
                <div style="font-size: .8rem; color: rgba(255,255,255,.76);">إيراد شهري متوقع</div>
                <div style="font-size: 1.55rem; font-weight: 800;">{{ number_format($overview['monthly_revenue'] / 12, 2) }} <span style="font-size: .8rem;">EGP</span></div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
