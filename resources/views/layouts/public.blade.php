<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Volver a Mí')</title>
    <meta name="description" content="@yield('description', 'Volver a Mí — Acompañamiento emocional sereno tras una ruptura amorosa.')">
    <style>
        :root {
            --brand: #6B5CE7;
            --brand-dark: #5446CC;
            --lavender: #9B9EF5;
            --bg-top: #F6F4FF;
            --bg-bottom: #FBF8F1;
            --card: #FFFFFF;
            --ink: #1E1B2E;
            --muted: #524E66;
            --border: #E5E0FA;
            --pill-bg: #EDE9FF;
            --lime: #DDF15B;
            --lime-ink: #191E00;
            --peach-soft: #FFEAE0;
            --peach-ink: #64280B;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
            color: var(--ink);
            line-height: 1.65;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a {
            color: var(--brand);
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .site-header {
            background: linear-gradient(135deg, var(--brand) 0%, var(--lavender) 100%);
            color: #FFFFFF;
            border-bottom-left-radius: 28px;
            border-bottom-right-radius: 28px;
            box-shadow: 0 10px 28px rgba(107, 92, 231, 0.18);
            padding: 18px 20px;
        }
        .header-inner {
            max-width: 880px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .brand-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #FFFFFF;
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: -0.02em;
        }
        .brand-link:hover { text-decoration: none; opacity: 0.94; }
        .brand-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            background: var(--lime);
            display: inline-block;
        }
        .header-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .nav-pill {
            display: inline-flex;
            align-items: center;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .nav-pill:hover {
            text-decoration: none;
            background: rgba(255, 255, 255, 0.28);
        }
        .nav-pill.active {
            background: #FFFFFF;
            color: var(--brand);
        }
        .main-wrap {
            flex: 1;
            width: 100%;
            max-width: 880px;
            margin: 32px auto 48px;
            padding: 0 20px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 10px 28px rgba(107, 92, 231, 0.08);
            margin-bottom: 20px;
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: var(--pill-bg);
            color: var(--brand-dark);
            margin-bottom: 12px;
        }
        .badge-lime {
            background: var(--lime);
            color: var(--lime-ink);
        }
        h1 {
            margin: 0 0 10px;
            font-size: 1.9rem;
            line-height: 1.25;
            letter-spacing: -0.02em;
            color: var(--ink);
        }
        h2 {
            margin: 24px 0 8px;
            font-size: 1.18rem;
            color: var(--brand-dark);
        }
        p {
            margin: 0 0 12px;
            color: var(--muted);
        }
        ul, ol {
            margin: 0 0 14px;
            padding-left: 22px;
            color: var(--muted);
        }
        li { margin-bottom: 6px; }
        .callout {
            background: var(--bg-top);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px 18px;
            margin: 16px 0;
        }
        .callout-warn {
            background: var(--peach-soft);
            border-color: #F7CBB7;
            color: var(--peach-ink);
        }
        .callout-warn p { color: var(--peach-ink); margin: 0; }
        .btn-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 20px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.92rem;
            text-decoration: none;
        }
        .btn:hover { text-decoration: none; opacity: 0.94; }
        .btn-primary {
            background: linear-gradient(135deg, var(--brand) 0%, #8376F2 100%);
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(107, 92, 231, 0.24);
        }
        .btn-secondary {
            background: #FFFFFF;
            color: var(--brand-dark);
            border: 1.5px solid var(--border);
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin-top: 18px;
        }
        .feature-item {
            background: var(--bg-top);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 18px;
        }
        .feature-item h3 {
            margin: 0 0 6px;
            font-size: 1rem;
            color: var(--ink);
        }
        .feature-item p {
            margin: 0;
            font-size: 0.9rem;
        }
        .site-footer {
            border-top: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.72);
            padding: 22px 20px;
        }
        .footer-inner {
            max-width: 880px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 0.88rem;
            color: var(--muted);
        }
        .footer-links {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        @media (max-width: 600px) {
            .card { padding: 20px; border-radius: 20px; }
            h1 { font-size: 1.55rem; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a href="{{ url('/') }}" class="brand-link">
                <span class="brand-dot"></span>
                <span>Volver a Mí</span>
            </a>
            <nav class="header-nav" aria-label="Enlaces legales y públicos">
                <a href="{{ url('/') }}" class="nav-pill {{ request()->is('/') ? 'active' : '' }}">Inicio</a>
                <a href="{{ url('/privacidad') }}" class="nav-pill {{ request()->is('privacidad') ? 'active' : '' }}">Privacidad</a>
                <a href="{{ url('/eliminar-cuenta') }}" class="nav-pill {{ request()->is('eliminar-cuenta') ? 'active' : '' }}">Eliminar cuenta</a>
            </nav>
        </div>
    </header>

    <main class="main-wrap">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div>© {{ date('Y') }} <strong>Volver a Mí</strong> · Bienestar emocional</div>
            <div class="footer-links">
                <a href="{{ url('/') }}">Inicio</a>
                <a href="{{ url('/privacidad') }}">Política de Privacidad</a>
                <a href="{{ url('/eliminar-cuenta') }}">Eliminar cuenta</a>
                <a href="mailto:jairferrerpajilla@gmail.com">jairferrerpajilla@gmail.com</a>
            </div>
        </div>
    </footer>
</body>
</html>
