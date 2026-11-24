<x-filament-widgets::widget>
    @if ($announcement && $palette)
        <div dir="rtl" style="display: grid; gap: .9rem; padding: 1.15rem 1.25rem; border-radius: 16px; border: 1px solid {{ $palette['border'] }}; background: {{ $palette['background'] }}; box-shadow: 0 18px 40px -28px rgba(15, 23, 42, .45);">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .8rem;">
                <div style="display: flex; align-items: center; gap: .75rem;">
                    <div style="width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,255,255,.72); color: {{ $palette['badge'] }}; font-size: 1.1rem; font-weight: 800;">
                        !
                    </div>
                    <div style="display: grid; gap: .18rem;">
                        <div style="font-size: 1.02rem; font-weight: 800; color: {{ $palette['title'] }};">{{ $announcement->title }}</div>
                        <div style="font-size: .82rem; color: {{ $palette['text'] }};">{{ $periodLabel }}</div>
                    </div>
                </div>

                <div style="display: inline-flex; align-items: center; min-height: 2rem; padding: .35rem .75rem; border-radius: 999px; background: {{ $palette['badgeBackground'] }}; color: {{ $palette['badge'] }}; font-size: .82rem; font-weight: 800;">
                    {{ $announcement->scope === 'company' ? 'إعلان خاص بالشركة' : 'إعلان عام' }}
                </div>
            </div>

            <div style="font-size: .96rem; line-height: 1.8; color: {{ $palette['text'] }}; white-space: pre-line;">
                {{ $announcement->message }}
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
