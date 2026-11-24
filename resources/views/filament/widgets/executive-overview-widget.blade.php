<x-filament-widgets::widget>
    <div class="dashboard-hero">
        <div class="dashboard-hero__intro">
            <div class="dashboard-hero__eyebrow">نظرة تنفيذية مباشرة</div>
            <h2 class="dashboard-hero__title">لوحة تحكم المرتبات والحضور</h2>
            <p class="dashboard-hero__text">
                مؤشرات واضحة تساعدك تتابع الالتزام اليومي، حالة الطلبات، صافي المرتبات، وأهم النقاط التي تحتاج تدخل سريع.
            </p>

            <div class="dashboard-hero__meta">
                <span>{{ $companyName }}</span>
                <span>{{ $periodLabel }}</span>
                <span>{{ number_format($overview['company_count']) }} شركة متاحة</span>
            </div>
        </div>

        <div class="dashboard-hero__grid">
            <div class="dashboard-kpi-card">
                <div class="dashboard-kpi-card__label">صافي كشف المرتبات</div>
                <div class="dashboard-kpi-card__value">{{ number_format($overview['net_payroll'], 2) }} <small>EGP</small></div>
                <div class="dashboard-kpi-card__hint">إجمالي المستحق في آخر كشف متاح</div>
            </div>

            <div class="dashboard-kpi-card">
                <div class="dashboard-kpi-card__label">الإضافي المعتمد</div>
                <div class="dashboard-kpi-card__value">{{ number_format($overview['approved_overtime_hours'], 1) }} <small>ساعة</small></div>
                <div class="dashboard-kpi-card__hint">ساعات إضافية جاهزة للدخول في الحساب</div>
            </div>

            <div class="dashboard-kpi-card">
                <div class="dashboard-kpi-card__label">العناصر المعلقة</div>
                <div class="dashboard-kpi-card__value">{{ number_format($overview['pending_leaves'] + $overview['pending_over_time_count']) }}</div>
                <div class="dashboard-kpi-card__hint">طلبات وإضافي بانتظار الاعتماد</div>
            </div>

            <div class="dashboard-kpi-card">
                <div class="dashboard-kpi-card__label">السلف النشطة</div>
                <div class="dashboard-kpi-card__value">{{ number_format($overview['active_loans']) }}</div>
                <div class="dashboard-kpi-card__hint">قروض وتقسيطات جارية على الموظفين</div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
