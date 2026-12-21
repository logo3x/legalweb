<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} · LegalWeb</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:url" content="{{ $canonical ?? url()->current() }}">
    <meta property="og:image" content="{{ url('/images/og-cover.png') }}">
    <meta property="og:locale" content="es_CO">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="/images/logo-icon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
    @include('marketing.partials.analytics')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    @stack('head')
    <style>
        :root {
            --navy: #1E3A5F; --navy-700: #16294a; --blue: #3A86FF; --blue-700: #1d4ed8;
            --page: #F5F7FA; --white: #fff; --ink: #0F172A; --body: #334155; --muted: #526077;
            --line: #E2E8F0; --line-soft: #EEF2F7; --green-50: #ECFDF5; --green-700: #047857;
            --amber-50: #FFFBEB; --amber-700: #B45309; --red-50: #FEF2F2; --red-700: #B91C1C;
            --radius: 12px;
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body { margin: 0; font-family: Inter, system-ui, sans-serif; font-size: 17px; line-height: 1.65; color: var(--body); background: var(--white); }
        a { color: var(--blue-700); }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
        h1, h2, h3 { font-family: Poppins, Inter, sans-serif; color: var(--ink); line-height: 1.25; text-wrap: balance; letter-spacing: -0.01em; }
        h1 { font-size: clamp(1.9rem, 4.2vw, 2.7rem); margin: 0 0 .6em; }
        h2 { font-size: clamp(1.35rem, 2.6vw, 1.7rem); margin: 2em 0 .6em; }
        h3 { font-size: 1.15rem; margin: 1.6em 0 .4em; }
        p, li { text-wrap: pretty; }
        .mk-wrap { width: min(1120px, 100% - 40px); margin-inline: auto; }
        .mk-narrow { width: min(760px, 100% - 40px); margin-inline: auto; }

        .mk-nav { position: sticky; top: 0; z-index: 20; background: rgba(255,255,255,.96); border-bottom: 1px solid var(--line-soft); }
        .mk-nav .mk-wrap { display: flex; align-items: center; gap: 24px; min-height: 64px; }
        .mk-nav__links { display: flex; gap: 22px; margin-right: auto; }
        .mk-nav__links a { color: var(--body); text-decoration: none; font-weight: 500; font-size: 15px; padding: 10px 0; }
        .mk-nav__links a:hover, .mk-nav__links a[aria-current="page"] { color: var(--navy); text-decoration: underline; text-underline-offset: 6px; }
        @media (max-width: 720px) { .mk-nav__links { display: none; } .mk-nav .mk-wrap { justify-content: space-between; } }

        .mk-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 10px 20px; border-radius: 999px; font: 600 15px/1.2 Inter, sans-serif; text-decoration: none; border: 0; cursor: pointer; transition: background-color .15s ease-out; }
        .mk-btn--primary { background: var(--navy); color: #fff; }
        .mk-btn--primary:hover { background: var(--navy-700); }
        .mk-btn--light { background: #fff; color: var(--navy); }
        .mk-btn--ghost { background: transparent; color: var(--navy); border: 1px solid var(--line); }

        .mk-crumbs { font-size: 14px; color: var(--muted); margin: 28px 0 18px; }
        .mk-crumbs a { color: var(--muted); }
        .mk-meta { font-size: 14px; color: var(--muted); margin: -0.4em 0 2em; }

        .mk-prose { font-size: 18px; }
        .mk-prose p { margin: 0 0 1.1em; }
        .mk-prose ul, .mk-prose ol { padding-left: 1.3em; margin: 0 0 1.2em; }
        .mk-prose li { margin-bottom: .45em; }
        .mk-prose code { font-size: .9em; background: var(--page); padding: 2px 6px; border-radius: 6px; }
        .mk-prose table { width: 100%; border-collapse: collapse; font-size: 16px; margin: 0 0 1.4em; }
        .mk-prose th, .mk-prose td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .mk-prose th { color: var(--ink); background: var(--page); }
        .mk-table-scroll { overflow-x: auto; }
        .mk-note { background: var(--page); border: 1px solid var(--line); border-radius: var(--radius); padding: 16px 18px; margin: 0 0 1.4em; font-size: 16px; }
        .mk-note--warn { background: var(--amber-50); border-color: #FDE68A; color: #78350F; }
        .mk-note strong { color: inherit; }

        .mk-cta { background: var(--navy); color: #fff; border-radius: 16px; padding: 28px; margin: 2.4em 0; }
        .mk-cta h2, .mk-cta h3 { color: #fff; margin-top: 0; }
        .mk-cta p { color: #DCE6F2; margin: 0 0 18px; }

        .mk-related { border-top: 1px solid var(--line); margin-top: 2.6em; padding-top: 1.4em; }
        .mk-related ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 10px; }

        footer.mk-foot { margin-top: 72px; border-top: 1px solid var(--line); background: var(--page); padding: 36px 0; font-size: 15px; color: var(--muted); }
        footer.mk-foot .mk-wrap { display: flex; flex-wrap: wrap; gap: 14px 28px; align-items: center; justify-content: space-between; }
        footer.mk-foot nav { display: flex; flex-wrap: wrap; gap: 8px 20px; }
        footer.mk-foot a { color: var(--body); }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    <a href="#contenido" style="position:absolute;left:-9999px;top:8px;background:#fff;padding:8px 12px;z-index:30;" onfocus="this.style.left='8px'" onblur="this.style.left='-9999px'">Saltar al contenido</a>
    <header class="mk-nav">
        <div class="mk-wrap">
            <a href="/" aria-label="LegalWeb, inicio" style="display:inline-flex;height:36px;">
                <img src="/images/logo.svg" alt="LegalWeb" style="height:36px;width:auto;">
            </a>
            <nav class="mk-nav__links" aria-label="Principal">
                <a href="{{ route('marketing.guides') }}" @if(request()->routeIs('marketing.guides', 'marketing.guide')) aria-current="page" @endif>Guías</a>
                <a href="{{ route('marketing.calculator') }}" @if(request()->routeIs('marketing.calculator*')) aria-current="page" @endif>Calculadora de términos</a>
                <a href="/#planes">Planes</a>
            </nav>
            <a href="{{ route('auth.google') }}" class="mk-btn mk-btn--primary">Probar gratis</a>
        </div>
    </header>

    <main id="contenido">
        @yield('content')
    </main>

    <footer class="mk-foot">
        <div class="mk-wrap">
            <span>© {{ date('Y') }} LegalWeb · Hecho en Colombia</span>
            <nav aria-label="Pie de página">
                <a href="/">Inicio</a>
                <a href="{{ route('marketing.guides') }}">Guías</a>
                <a href="{{ route('marketing.calculator') }}">Calculadora de términos</a>
                <a href="/portal/terminos">Términos</a>
                <a href="/portal/privacidad">Privacidad</a>
                <a href="#" data-cookie-settings>Cookies</a>
            </nav>
        </div>
    </footer>
</body>
</html>
