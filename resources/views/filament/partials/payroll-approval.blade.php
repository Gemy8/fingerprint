<style>
    .pay-status { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 14px; padding: 12px 16px; border-radius: 18px; background: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 6px 18px rgba(15,23,42,.05); direction: rtl; }
    .pay-status .pill { padding: 5px 14px; border-radius: 999px; font-weight: 700; font-size: 13px; }
    .pay-status .pill.draft { color: #92400e; background: #fef3c7; }
    .pay-status .pill.approved { color: #047857; background: #d1fae5; }
    .pay-status .pill.paid { color: #0369a1; background: #e0f2fe; }
    .pay-status .when { font-size: 12px; color: #64748b; }
    .pay-status .fi-btn { border-radius: 12px !important; font-weight: 600; }
    .pay-status .rb-approve { background: #10b981 !important; color: #fff !important; box-shadow: 0 4px 12px rgba(16,185,129,.25) !important; }
    .pay-status .rb-approve:hover { background: #059669 !important; }
    .pay-status .rb-sky { background: #e0f2fe !important; color: #0369a1 !important; box-shadow: none !important; }
    .pay-status .rb-sky:hover { background: #bae6fd !important; }
    .pay-status .rb-amber { background: #fef3c7 !important; color: #92400e !important; box-shadow: none !important; }
    .pay-status .rb-amber:hover { background: #fde68a !important; }
</style>
<div class="pay-status">
    <span class="pill {{ in_array($run->status, ['draft','approved','paid'], true) ? $run->status : 'draft' }}">
        حالة الكشف: {{ \App\Models\PayrollRun::statusLabel($run->status) }}
    </span>

    @if ($run->approved_at)
        <span class="when">اعتُمد في {{ $run->approved_at->format('Y-m-d H:i') }}</span>
    @endif
    @if ($run->paid_at)
        <span class="when">صُرف في {{ $run->paid_at->format('Y-m-d H:i') }}</span>
    @endif

    @if ($run->status === 'draft' && $this->canApprovePayroll())
        <x-filament::button class="rb-approve" icon="heroicon-m-check-badge" wire:click="approveRun"
            wire:confirm="سيتم اعتماد الكشف وقفله، وتُحتسب أقساط السلف كمخصومة. هل تريد المتابعة؟">
            اعتماد الكشف
        </x-filament::button>
    @endif

    @if ($run->status === 'approved' && $this->canApprovePayroll())
        <x-filament::button class="rb-sky" icon="heroicon-m-banknotes" wire:click="markRunPaid"
            wire:confirm="تأكيد أنه تم صرف المرتبات؟ بعد الصرف لا يمكن إعادة فتح الكشف.">
            تسجيل الصرف
        </x-filament::button>
    @endif

    @if ($run->status === 'approved' && $this->canReopenPayroll())
        <x-filament::button class="rb-amber" icon="heroicon-m-arrow-uturn-left" wire:click="reopenRun"
            wire:confirm="إعادة فتح الكشف كمسودة؟ ستُلغى أقساط السلف المحسوبة عليه حتى إعادة الاعتماد.">
            إعادة فتح كمسودة
        </x-filament::button>
    @endif
</div>

