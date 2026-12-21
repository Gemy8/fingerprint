<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f4f5f9">
    <link rel="manifest" href="/portal-manifest.json">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/icons/portal-icon-180.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/icons/portal-icon-192.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="حضور وانصراف">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>@yield('title', 'بصمة')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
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
            --ok: #0f766e;
            --ok-bg: #ecfdf5;
            --warn: #b45309;
            --warn-bg: #fffbeb;
            --danger: #b91c1c;
            --danger-bg: #fef2f2;
            --info: #1d4ed8;
            --info-bg: #eff6ff;
        }

        * { box-sizing: border-box; }

        html, body { margin: 0; padding: 0; }

        body {
            font-family: 'Cairo', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif;
            background: var(--bg);
            color: var(--ink);
            font-size: 15px;
            line-height: 1.6;
            -webkit-text-size-adjust: 100%;
        }

        .wrap { max-width: 560px; margin: 0 auto; padding: 14px 14px 36px; }

        .card {
            background: var(--card);
            border-radius: 14px;
            border-top: 4px solid var(--primary);
            box-shadow: 0 1px 3px rgba(15, 23, 42, .08);
            padding: 16px;
            margin-bottom: 14px;
        }

        .card-title { font-size: .95rem; font-weight: 700; margin: 0 0 12px; }
        .muted { color: var(--muted); font-size: .85rem; }
        .center { text-align: center; }

        .brand { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .brand-name { font-weight: 700; font-size: 1.05rem; }
        .brand-sub { color: var(--muted); font-size: .8rem; }

        .field { margin-bottom: 12px; }
        .field label { display: block; font-size: .85rem; color: var(--muted); margin-bottom: 6px; }
        .input {
            width: 100%;
            padding: 12px 14px;
            font-family: inherit;
            font-size: 16px;
            color: var(--ink);
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
        }
        .input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, .12); }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 52px;
            padding: 12px 18px;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
            background: var(--primary);
            border: 0;
            border-radius: 12px;
            cursor: pointer;
            transition: background .15s ease, opacity .15s ease;
        }
        .btn:hover { background: var(--primary-dark); }
        .btn-soft { background: var(--soft); color: #312e81; }
        .btn-soft:hover { background: #e0e7ff; }
        .btn:disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; }
        .btn-soft:disabled { background: #f1f5f9; color: #94a3b8; }
        .btn-ghost { background: #fff; color: #374151; border: 1px solid var(--line); }
        .btn-ghost:hover { background: #f8fafc; }
        .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .btn-sm { min-height: 40px; font-size: .85rem; padding: 8px 14px; width: auto; }

        .alert { border-radius: 12px; padding: 12px 14px; font-size: .88rem; margin-bottom: 12px; }
        .alert-error { background: var(--danger-bg); color: var(--danger); }
        .alert-ok { background: var(--ok-bg); color: var(--ok); }
        .alert-info { background: var(--info-bg); color: var(--info); }

        .state-value { font-size: 1.5rem; font-weight: 700; margin: 4px 0 2px; }
        .state-value.is-in { color: var(--ok); }
        .state-value.is-out { color: var(--warn); }

        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge.ok { background: var(--ok-bg); color: var(--ok); }
        .badge.warn { background: var(--warn-bg); color: var(--warn); }
        .badge.danger { background: var(--danger-bg); color: var(--danger); }
        .badge.info { background: var(--info-bg); color: var(--info); }
        .badge.muted { background: #f1f5f9; color: var(--muted); }

        .row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-top: 1px solid #f1f5f9; }
        .row:first-child { border-top: 0; }
        .row-time { font-weight: 700; font-variant-numeric: tabular-nums; }
        .empty { color: var(--muted); font-size: .85rem; padding: 6px 0; }

        .table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .table th { text-align: start; color: var(--muted); font-weight: 600; font-size: .75rem; padding: 6px 4px; border-bottom: 1px solid var(--line); }
        .table td { padding: 8px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table tr:last-child td { border-bottom: 0; }
        .num { font-variant-numeric: tabular-nums; }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, .45);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner[hidden] { display: none; }

        .link-btn { background: none; border: 0; padding: 0; font-family: inherit; font-size: .85rem; color: var(--muted); cursor: pointer; }
        .link-btn:hover { color: var(--danger); }
    </style>
    @stack('head')
</head>
<body>
    <main class="wrap">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
