@php
    $statusColors = ['draft' => '#92400e;background:#fef3c7', 'approved' => '#166534;background:#dcfce7', 'paid' => '#1e3a8a;background:#dbeafe'];
@endphp
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:12px;direction:rtl;">
    <span style="padding:4px 12px;border-radius:999px;font-weight:700;font-size:13px;color:{{ $statusColors[$run->status] ?? $statusColors['draft'] }};">
        حالة الكشف: {{ \App\Models\PayrollRun::statusLabel($run->status) }}
    </span>

    @if ($run->approved_at)
        <span style="font-size:12px;color:#6b7280;">اعتُمد في {{ $run->approved_at->format('Y-m-d H:i') }}</span>
    @endif
    @if ($run->paid_at)
        <span style="font-size:12px;color:#6b7280;">صُرف في {{ $run->paid_at->format('Y-m-d H:i') }}</span>
    @endif

    @if ($run->status === 'draft' && $this->canApprovePayroll())
        <x-filament::button color="success" icon="heroicon-m-check-badge" wire:click="approveRun"
            wire:confirm="سيتم اعتماد الكشف وقفله، وتُحتسب أقساط السلف كمخصومة. هل تريد المتابعة؟">
            اعتماد الكشف
        </x-filament::button>
    @endif

    @if ($run->status === 'approved' && $this->canApprovePayroll())
        <x-filament::button color="info" icon="heroicon-m-banknotes" wire:click="markRunPaid"
            wire:confirm="تأكيد أنه تم صرف المرتبات؟ بعد الصرف لا يمكن إعادة فتح الكشف.">
            تسجيل الصرف
        </x-filament::button>
    @endif

    @if ($run->status === 'approved' && $this->canReopenPayroll())
        <x-filament::button color="warning" icon="heroicon-m-arrow-uturn-left" wire:click="reopenRun"
            wire:confirm="إعادة فتح الكشف كمسودة؟ ستُلغى أقساط السلف المحسوبة عليه حتى إعادة الاعتماد.">
            إعادة فتح كمسودة
        </x-filament::button>
    @endif
</div>
