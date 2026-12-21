@php
    // الصفحة دي بتتعرض قبل ما يكون فيه مستخدم مسجل، فمنعتمدش على الجلسة.
    $currentPath = trim(request()->path(), '/');
    $isPortal = str_starts_with($currentPath, 'portal');
    $signedIn = false;
    try {
        $signedIn = auth()->check();
    } catch (\Throwable $e) {
        $signedIn = false;
    }

    $homeUrl = $isPortal ? url('/portal') : ($signedIn ? url('/admin') : url('/'));
    $homeLabel = $isPortal ? 'بوابة الموظف' : ($signedIn ? 'لوحة التحكم' : 'الصفحة الرئيسية');

    // «رجوع» لينك حقيقى للصفحة اللى جاى منها المستخدم (Referer)، مش history.back():
    // الرجوع بالتاريخ بيفشل لو الصفحة اتفتحت من ريدايركت أو من لينك مباشر أو لو
    // الصفحة نفسها متكررة فى التاريخ، وقتها المتصفح بيرجع لنفس الصفحة ومفيش حاجة بتحصل.
    $backUrl = null;
    $referer = request()->headers->get('referer');
    if (is_string($referer) && $referer !== '') {
        $parts = parse_url($referer);
        $refHost = $parts['host'] ?? null;
        $refScheme = strtolower($parts['scheme'] ?? '');
        $refPath = trim($parts['path'] ?? '', '/');

        $isSameHost = $refHost === request()->getHost();
        $isHttp = in_array($refScheme, ['http', 'https'], true);
        $isSamePage = $refPath === $currentPath;
        $isLoginPage = str_contains($refPath, 'login');

        if ($isSameHost && $isHttp && $refPath !== '' && ! $isSamePage && ! $isLoginPage) {
            $backUrl = $referer;
        }
    }

    $backUrl = $backUrl ?: $homeUrl;
    $showHomeButton = $backUrl !== $homeUrl;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>{{ $code }} - {{ $heading }} | بصمة</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#f4f5f9" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0b1120" media="(prefers-color-scheme: dark)">
    <link rel="manifest" href="{{ $isPortal ? '/portal-manifest.json' : '/manifest.json' }}">
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <link rel="apple-touch-icon" href="/images/icons/portal-icon-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var theme = localStorage.getItem('theme');
                var dark = theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (dark) document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --bg: #f4f5f9;
            --card: #ffffff;
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --soft: #eef2ff;
            --soft-ink: #4338ca;
            --shadow: 0 1px 3px rgba(15, 23, 42, .06), 0 18px 40px -24px rgba(79, 70, 229, .45);
        }

        .dark {
            --ink: #e5e7eb;
            --muted: #94a3b8;
            --line: #1e293b;
            --bg: #0b1120;
            --card: #111827;
            --soft: #1e1b4b;
            --soft-ink: #c7d2fe;
            --shadow: 0 1px 3px rgba(0, 0, 0, .4), 0 18px 40px -24px rgba(0, 0, 0, .6);
        }

        * { box-sizing: border-box; }

        html, body { margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 18px;
            font-family: 'Cairo', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif;
            font-size: 15px;
            line-height: 1.65;
            color: var(--ink);
            background-color: var(--bg);
            background-image:
                radial-gradient(circle at top right, rgba(139, 92, 246, .12), transparent 24rem),
                radial-gradient(circle at top left, rgba(14, 165, 233, .08), transparent 18rem);
            -webkit-text-size-adjust: 100%;
        }

        .shell { width: 100%; max-width: 440px; }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .brand img { height: 34px; width: auto; display: block; }
        .brand .logo-dark { display: none; }
        .dark .brand .logo-light { display: none; }
        .dark .brand .logo-dark { display: block; }

        .card {
            background: var(--card);
            border-radius: 18px;
            border-top: 4px solid var(--primary);
            box-shadow: var(--shadow);
            padding: 28px 24px 22px;
            text-align: center;
        }

        .icon {
            width: 68px;
            height: 68px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--soft);
            color: var(--soft-ink);
        }

        .icon svg { width: 32px; height: 32px; }

        .code {
            display: inline-block;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .12em;
            color: var(--soft-ink);
            background: var(--soft);
            border-radius: 999px;
            padding: 2px 12px;
            margin-bottom: 10px;
        }

        h1 {
            font-size: 1.28rem;
            font-weight: 700;
            margin: 0 0 8px;
            letter-spacing: -.01em;
        }

        p {
            margin: 0 auto 22px;
            max-width: 34ch;
            color: var(--muted);
            font-size: .92rem;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 0 20px;
            border-radius: 12px;
            font-family: inherit;
            font-size: .95rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 0;
            transition: background-color .15s ease, box-shadow .15s ease, transform .15s ease;
        }

        .btn svg { width: 18px; height: 18px; }

        .btn-primary {
            background: var(--primary);
            color: #fff;
            box-shadow: 0 6px 16px -6px rgba(79, 70, 229, .65);
            flex: 1 1 150px;
        }

        .btn-primary:hover { background: var(--primary-dark); }
        .btn-primary:active { transform: translateY(1px); }

        .btn-ghost {
            background: var(--card);
            color: var(--ink);
            box-shadow: inset 0 0 0 1px var(--line);
            flex: 1 1 150px;
        }

        .btn-ghost:hover { background: var(--soft); color: var(--soft-ink); }

        .btn:focus-visible {
            outline: 3px solid rgba(79, 70, 229, .35);
            outline-offset: 2px;
        }

        .foot {
            margin-top: 16px;
            text-align: center;
            font-size: .78rem;
            color: var(--muted);
        }

        @media (max-width: 420px) {
            .card { padding: 24px 18px 18px; border-radius: 16px; }
            h1 { font-size: 1.18rem; }
            .actions { flex-direction: column; }
            .btn { width: 100%; flex: 1 1 auto; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <div class="brand">
            <img class="logo-light" src="/images/logo.png" alt="بصمة">
            <img class="logo-dark" src="/images/logo-dark.png" alt="بصمة">
        </div>

        <div class="card">
            <div class="icon" aria-hidden="true">
                @if ($code === 403)
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l7 3v5.5c0 4.3-2.9 8.2-7 9.5-4.1-1.3-7-5.2-7-9.5V6l7-3z"></path>
                        <path d="M12 8.5v4"></path>
                        <path d="M12 15.8h.01"></path>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="6.5"></circle>
                        <path d="M20 20l-4.2-4.2"></path>
                        <path d="M8.8 11h4.4"></path>
                    </svg>
                @endif
            </div>
            <div class="code">{{ $code }}</div>
            <h1>{{ $heading }}</h1>
            <p>{{ $message }}</p>

            <div class="actions">
                <a id="back-btn" class="btn btn-primary" href="{{ $backUrl }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 5l7 7-7 7"></path>
                    </svg>
                    رجوع
                </a>
                @if ($showHomeButton)
                    <a class="btn btn-ghost" href="{{ $homeUrl }}">{{ $homeLabel }}</a>
                @endif
            </div>
        </div>

        <div class="foot">بصمة — نظام الحضور والانصراف</div>
    </main>

</body>
</html>
