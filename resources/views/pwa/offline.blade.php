<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1d4ed8">
    <title>Offline &bull; {{ config('app.platform_name', 'ShopManager') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/icons/icon-192x192.png') }}">
    <style>
        :root {
            color-scheme: light;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(180deg, #fbfcfe 0%, #eff4ff 100%);
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 24px;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        .icon-wrap {
            width: 72px;
            height: 72px;
            margin: 0 auto 20px;
            border-radius: 20px;
            background: #eff6ff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .icon-wrap img {
            width: 52px;
            height: 52px;
            object-fit: contain;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 9999px;
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
        }
        p {
            margin: 0 0 24px;
            font-size: 14px;
            line-height: 1.6;
            color: #475569;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        button {
            appearance: none;
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            background: #1d4ed8;
            color: #ffffff;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        button:hover {
            background: #1e40af;
        }
        button:active {
            transform: scale(0.98);
        }
        a {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            text-decoration: none;
            background: #f1f5f9;
        }
        a:hover {
            background: #e2e8f0;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="icon-wrap">
            <img src="{{ asset('images/icons/icon-192x192.png') }}" alt="{{ config('app.platform_name', 'ShopManager') }}">
        </div>
        <span class="badge">Offline Mode</span>
        <h1>You're currently offline</h1>
        <p>
            {{ config('app.platform_name', 'ShopManager') }} needs an internet connection to load live inventory, orders, and storefront pages. Check your connection and try again.
        </p>
        <div class="actions">
            <button type="button" onclick="window.location.reload()">Try Again</button>
            <a href="/">Go to Home</a>
        </div>
    </main>
    <script>
        window.addEventListener('online', function () {
            window.location.reload();
        });
    </script>
</body>
</html>
