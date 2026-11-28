<x-filament-widgets::widget>
    <style>
        .basma-welcome { position:relative; overflow:hidden; display:flex; align-items:center; justify-content:space-between; gap:16px; padding:22px 28px; border-radius:20px; color:#fff; background:linear-gradient(120deg,#312e81 0%,#4338ca 45%,#0f766e 100%); box-shadow:0 10px 30px -12px rgba(49,46,129,.55); }
        .basma-welcome .bw-art { flex-shrink:0; width:300px; max-width:38%; line-height:0; }
        .basma-welcome .bw-art svg { width:100%; height:auto; }
        @media (max-width: 700px) { .basma-welcome { padding:18px; } .basma-welcome .bw-art { display:none; } }
    </style>

    <div class="basma-welcome">
        <div style="position:absolute; inset-inline-end:-60px; top:-70px; width:220px; height:220px; border-radius:50%; background:rgba(255,255,255,.06);"></div>
        <div style="position:absolute; inset-inline-start:-40px; bottom:-90px; width:200px; height:200px; border-radius:50%; background:rgba(255,255,255,.05);"></div>

        <div style="position:relative; z-index:1; min-width:0;">
            <div style="display:inline-block; padding:3px 12px; border-radius:999px; background:rgba(255,255,255,.16); font-size:12px; font-weight:600; margin-bottom:10px;">
                {{ $dateLabel }}
            </div>
            <div style="font-size:26px; font-weight:800; line-height:1.3;">
                {{ $greeting }}{{ $userName ? '، ' . $userName : '' }} 👋
            </div>
            <div style="font-size:14px; opacity:.88; margin-top:6px; max-width:520px; line-height:1.7;">
                {{ $message }}
            </div>
            @if ($companyName)
                <div style="margin-top:12px; font-size:12px; opacity:.8;">{{ $companyName }}</div>
            @endif
        </div>

        <div class="bw-art" aria-hidden="true">
            <svg viewBox="0 0 320 220" xmlns="http://www.w3.org/2000/svg">
                <ellipse cx="160" cy="200" rx="135" ry="12" fill="#000" opacity=".18"/>
                <!-- dashboard card -->
                <rect x="70" y="30" width="190" height="130" rx="14" fill="#fff"/>
                <rect x="70" y="30" width="190" height="24" rx="14" fill="#e0e7ff"/>
                <rect x="70" y="42" width="190" height="12" fill="#e0e7ff"/>
                <circle cx="86" cy="42" r="3.5" fill="#6366f1"/><circle cx="98" cy="42" r="3.5" fill="#14b8a6"/><circle cx="110" cy="42" r="3.5" fill="#a5b4fc"/>
                <rect x="82" y="66" width="52" height="34" rx="8" fill="#ccfbf1"/>
                <rect x="90" y="74" width="22" height="5" rx="2.5" fill="#0f766e"/><rect x="90" y="85" width="34" height="8" rx="3" fill="#14b8a6"/>
                <rect x="142" y="66" width="52" height="34" rx="8" fill="#e0e7ff"/>
                <rect x="150" y="74" width="22" height="5" rx="2.5" fill="#4338ca"/><rect x="150" y="85" width="34" height="8" rx="3" fill="#6366f1"/>
                <rect x="202" y="66" width="46" height="34" rx="8" fill="#f1f5f9"/>
                <rect x="210" y="74" width="20" height="5" rx="2.5" fill="#64748b"/><rect x="210" y="85" width="28" height="8" rx="3" fill="#94a3b8"/>
                <rect x="82" y="110" width="12" height="38" rx="3" fill="#a5b4fc"/><rect x="100" y="122" width="12" height="26" rx="3" fill="#5eead4"/>
                <rect x="118" y="104" width="12" height="44" rx="3" fill="#6366f1"/><rect x="136" y="116" width="12" height="32" rx="3" fill="#14b8a6"/>
                <polyline points="160,140 182,124 204,132 240,112" fill="none" stroke="#4338ca" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="240" cy="112" r="5" fill="#14b8a6"/>
                <rect x="140" y="160" width="50" height="8" rx="4" fill="#c7d2fe"/>
                <rect x="120" y="168" width="90" height="8" rx="4" fill="#a5b4fc"/>
                <!-- fingerprint badge -->
                <circle cx="52" cy="70" r="30" fill="#14b8a6"/>
                <circle cx="52" cy="70" r="30" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="3"/>
                <g fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round">
                    <path d="M38 66a14 14 0 0 1 28 0"/><path d="M42 80c-2-6-2-10-2-14a12 12 0 0 1 24 0c0 8 1 12 3 16"/>
                    <path d="M47 84c-2-5-3-9-3-18a8 8 0 0 1 16 0c0 7 1 11 2 14"/><path d="M52 66v8c0 4 1 7 3 10"/>
                </g>
                <!-- clock -->
                <circle cx="268" cy="150" r="24" fill="#fff"/><circle cx="268" cy="150" r="24" fill="none" stroke="#4338ca" stroke-width="5"/>
                <path d="M268 136v14l9 6" fill="none" stroke="#0f766e" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <!-- calendar -->
                <rect x="262" y="14" width="42" height="42" rx="8" fill="#fff"/>
                <rect x="262" y="14" width="42" height="13" rx="8" fill="#6366f1"/><rect x="262" y="21" width="42" height="6" fill="#6366f1"/>
                <circle cx="274" cy="38" r="3" fill="#14b8a6"/><circle cx="283" cy="38" r="3" fill="#c7d2fe"/><circle cx="292" cy="38" r="3" fill="#c7d2fe"/>
                <circle cx="274" cy="48" r="3" fill="#c7d2fe"/><circle cx="283" cy="48" r="3" fill="#14b8a6"/>
                <!-- person -->
                <rect x="40" y="150" width="14" height="40" rx="6" fill="#1e1b4b"/><rect x="58" y="150" width="14" height="40" rx="6" fill="#1e1b4b"/>
                <rect x="36" y="186" width="20" height="8" rx="4" fill="#0f172a"/><rect x="56" y="186" width="20" height="8" rx="4" fill="#0f172a"/>
                <path d="M34 152c0-18 8-30 22-30s22 12 22 30z" fill="#5eead4"/>
                <path d="M78 134l22-8" stroke="#5eead4" stroke-width="10" stroke-linecap="round"/><circle cx="102" cy="125" r="5.5" fill="#fcd9b6"/>
                <rect x="51" y="108" width="10" height="12" rx="4" fill="#fcd9b6"/>
                <circle cx="56" cy="100" r="14" fill="#fcd9b6"/>
                <path d="M42 98c0-12 8-17 15-17s14 5 14 15c-5-2-9-6-12-9-3 5-9 9-17 11z" fill="#1e1b4b"/>
                <!-- plant -->
                <rect x="296" y="176" width="16" height="18" rx="3" fill="#c7d2fe"/>
                <path d="M304 176c-12-8-14-20-8-30 8 6 10 18 8 30zM304 176c10-6 14-16 10-28-8 6-12 16-10 28z" fill="#2dd4bf"/>
                <!-- sparkles -->
                <path d="M222 20l3 8 8 3-8 3-3 8-3-8-8-3 8-3z" fill="#fff" opacity=".85"/>
                <circle cx="20" cy="30" r="4" fill="#fff" opacity=".5"/><circle cx="210" cy="190" r="3" fill="#fff" opacity=".5"/>
            </svg>
        </div>
    </div>
</x-filament-widgets::widget>
