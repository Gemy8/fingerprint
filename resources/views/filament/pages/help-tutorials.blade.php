<x-filament-panels::page>
    @php
        $sections = $this->sections();
        $strips = ['#e7e6f3', '#fde8d7', '#dcf1e4', '#dbeafe', '#fef3c7', '#fce7f3', '#ccfbf1', '#ede9fe'];
        $panelPath = trim(\Filament\Facades\Filament::getCurrentPanel()?->getPath() ?? 'admin', '/');
        $i = 0;
    @endphp

    <style>
        .help-wrap { direction: rtl; display: grid; gap: 28px; }
        .help-section-title { font-size: 17px; font-weight: 800; color: #0f172a; margin-bottom: 12px; }
        .help-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; align-items: start; }
        .help-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .08); overflow: hidden; color: #0f172a; }
        .help-strip { height: 8px; }
        .help-body { padding: 16px; display: grid; gap: 10px; }
        .help-title { font-size: 16px; font-weight: 800; }
        .help-desc { color: #64748b; font-size: 13px; line-height: 1.7; }
        .help-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
        .help-soon { display: inline-flex; align-items: center; border-radius: 999px; background: #f1f5f9; color: #64748b; font-size: 12px; font-weight: 700; padding: 4px 10px; width: fit-content; }
        .help-video { position: relative; width: 100%; aspect-ratio: 16 / 9; border-radius: 10px; overflow: hidden; background: #0f172a; }
        .help-video iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }

        .help-contact-body { padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .help-contact-info { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .help-contact-icon { width: 46px; height: 46px; border-radius: 50%; background: #e7e6f3; color: #4f46e5; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .help-contact-icon svg { width: 24px; height: 24px; }
        .help-contact-heading { font-size: 16px; font-weight: 800; }
        .help-contact-text { color: #64748b; font-size: 13px; line-height: 1.7; }
        .help-contact-name { font-size: 14px; font-weight: 700; margin-top: 4px; direction: ltr; text-align: right; }
        .help-contact-phone { direction: ltr; unicode-bidi: embed; font-weight: 800; color: #4f46e5; text-decoration: none; }
        .help-contact-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .help-btn { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 8px; padding: 8px 14px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .help-btn svg { width: 16px; height: 16px; }
        .help-btn-primary { background: #4f46e5; color: #fff; }
        .help-btn-primary:hover { background: #4338ca; }
        .help-btn-soft { background: #dcf1e4; color: #166534; }
        .help-btn-soft:hover { background: #c9ead6; }
        @media (max-width: 640px) {
            .help-contact-body { flex-direction: column; align-items: stretch; }
            .help-contact-actions .help-btn { flex: 1; justify-content: center; }
        }

        html.dark .help-card { background: #1f2937; border-color: #374151; color: #f9fafb; }
        html.dark .help-section-title { color: #f9fafb; }
        html.dark .help-desc, html.dark .help-contact-text { color: #9ca3af; }
        html.dark .help-soon { background: #374151; color: #d1d5db; }
        html.dark .help-contact-icon { background: #312e81; color: #c7d2fe; }
        html.dark .help-contact-phone { color: #a5b4fc; }
    </style>

    <div class="help-wrap">
        @foreach ($sections as $section => $items)
            <section>
                <div class="help-section-title">{{ $section }}</div>
                <div class="help-grid">
                    @foreach ($items as $item)
                        <div class="help-card" x-data="{ open: false }">
                            <div class="help-strip" style="background: {{ $strips[$i++ % count($strips)] }}"></div>
                            <div class="help-body">
                                <div class="help-title">{{ $item['title'] }}</div>
                                <div class="help-desc">{{ $item['description'] }}</div>

                                @if ($item['embed'])
                                    <template x-if="open">
                                        <div class="help-video">
                                            <iframe src="{{ $item['embed'] }}" title="{{ $item['title'] }}" loading="lazy"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen"
                                                allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                        </div>
                                    </template>
                                @else
                                    <span class="help-soon">قريباً</span>
                                @endif

                                <div class="help-actions">
                                    @if ($item['embed'])
                                        <x-filament::button size="sm" icon="heroicon-m-play" x-on:click="open = ! open">
                                            <span x-text="open ? 'إغلاق الفيديو' : 'شاهد الفيديو'"></span>
                                        </x-filament::button>
                                    @endif
                                    <x-filament::button size="sm" color="gray" tag="a" icon="heroicon-m-arrow-top-right-on-square"
                                        href="{{ url($panelPath . '/' . $item['path']) }}">
                                        افتح الصفحة
                                    </x-filament::button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- المساعدة والدعم: آخر الصفحة --}}
        <section>
            <div class="help-section-title">المساعدة والدعم</div>
            <div class="help-card">
                <div class="help-strip" style="background: #e7e6f3"></div>
                <div class="help-contact-body">
                    <div class="help-contact-info">
                        <div class="help-contact-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                        </div>
                        <div>
                            <div class="help-contact-heading">تحتاج مساعدة؟ فريق الدعم معاك</div>
                            <div class="help-contact-text">لو عندك سؤال أو واجهتك مشكلة في أي صفحة، تواصل معنا مباشرة وهنرد عليك في أقرب وقت.</div>
                            <div class="help-contact-name">Eng / Gamal Mohamed</div>
                            <div class="help-contact-name"><a class="help-contact-phone" href="tel:+201228448050">+2 01228448050</a></div>
                        </div>
                    </div>
                    <div class="help-contact-actions">
                        <a class="help-btn help-btn-primary" href="tel:+201228448050">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                            اتصل بنا
                        </a>
                        <a class="help-btn help-btn-soft" href="https://wa.me/201228448050" target="_blank" rel="noopener">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM2.25 12.76c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.076-4.076a1.526 1.526 0 0 1 1.037-.443 48.282 48.282 0 0 0 5.68-.494c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>
                            واتساب
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>
