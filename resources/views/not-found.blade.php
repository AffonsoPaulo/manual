@use('ServeraCloud\Manual\Support\ManualText')
<!DOCTYPE html>
<html lang="{{ ManualText::htmlLang() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ManualText::get('not_found_title') }} · {{ $siteTitle }}</title>
    @if (config('manual.assets.enabled', true))
    <link rel="stylesheet" href="{{ asset('vendor/manual/fonts.css') }}">
    @endif
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 2rem;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f9fafb;
            color: #111827;
            -webkit-font-smoothing: antialiased;
        }

        main {
            width: min(480px, 100%);
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 2.75rem 2.25rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 4px 12px rgba(0,0,0,0.04);
            text-align: center;
        }

        .not-found-num {
            font-family: 'Outfit', -apple-system, sans-serif;
            font-size: clamp(3.5rem, 12vw, 5.5rem);
            font-weight: 800;
            letter-spacing: -0.05em;
            color: #e5e7eb;
            line-height: 1;
            margin-bottom: 0.5rem;
            display: block;
        }

        h1 {
            font-family: 'Outfit', -apple-system, sans-serif;
            font-size: clamp(1.25rem, 3vw, 1.5rem);
            font-weight: 700;
            letter-spacing: -0.025em;
            color: #111827;
            margin-bottom: 0.75rem;
            line-height: 1.2;
        }

        p {
            font-size: 0.9375rem;
            line-height: 1.65;
            color: #6b7280;
            margin-bottom: 2rem;
        }

        a {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.625rem 1.25rem;
            background: #2563eb;
            color: #ffffff;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.12s;
        }
        a:hover { background: #1d4ed8; }
    </style>
</head>

<body>
    <main>
        <span class="not-found-num" aria-hidden="true">404</span>
        <h1>{{ ManualText::get('not_found_title') }}</h1>
        <p>{{ ManualText::get('not_found_text') }}</p>
        <a href="{{ $homeUrl }}">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true">
                <path d="M8.5 2.5L5 6.5L8.5 10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ ManualText::get('not_found_home') }}
        </a>
    </main>
</body>

</html>
