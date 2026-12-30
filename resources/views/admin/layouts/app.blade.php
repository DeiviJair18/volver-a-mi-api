<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin') — Volver a Mí</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --cream: #FBF8F1;
            --white: #FFFFFF;
            --indigo: #5B5CE6;
            --indigo-dark: #4647C9;
            --lavender: #9B9EF5;
            --lilac: #EDE6FF;
            --lilac-soft: #F4EEFF;
            --peach: #F69D73;
            --peach-soft: #FFE8DC;
            --lime: #DDF15B;
            --lime-ink: #191E00;
            --charcoal: #1B1C20;
            --ink: #1C192B;
            --muted: #484458;
            --border: #E3E0F3;
            --danger: #BA1A1A;
            --danger-soft: #FDECEC;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--cream);
            color: var(--ink);
            line-height: 1.5;
        }
        .topbar {
            background: linear-gradient(135deg, var(--indigo) 0%, var(--lavender) 100%);
            color: var(--white);
            border-bottom-left-radius: 28px;
            border-bottom-right-radius: 28px;
            box-shadow: 0 10px 28px rgba(91, 92, 230, 0.18);
            padding: 18px 28px;
        }
        .topbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--white);
            text-decoration: none;
            font-weight: 800;
            font-size: 1.15rem;
            letter-spacing: -0.02em;
        }
        .brand-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            background: var(--lime);
            display: inline-block;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .topbar-nav {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.16);
            padding: 5px;
            border-radius: 999px;
        }
        .topbar-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            color: rgba(255, 255, 255, 0.92);
            text-decoration: none;
            font-size: 0.86rem;
            font-weight: 700;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .topbar-tab:hover {
            background: rgba(255, 255, 255, 0.18);
        }
        .topbar-tab.active {
            background: var(--white);
            color: var(--indigo);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .admin-pill {
            background: rgba(255, 255, 255, 0.18);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .container {
            max-width: 1120px;
            margin: 28px auto 56px;
            padding: 0 24px;
        }
        .card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 8px 24px rgba(91, 92, 230, 0.07);
        }
        .alert {
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 0.92rem;
        }
        .alert-success {
            background: #F1F7DE;
            border: 1px solid var(--lime);
            color: var(--lime-ink);
        }
        .alert-error {
            background: var(--danger-soft);
            border: 1px solid #F5B5B5;
            color: var(--danger);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 999px;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: transform 0.12s ease, opacity 0.15s ease, background 0.15s ease;
        }
        .btn:hover { opacity: 0.94; }
        .btn:active { transform: scale(0.98); }
        .btn-primary {
            background: linear-gradient(135deg, var(--indigo), #7476F0);
            color: var(--white);
            box-shadow: 0 6px 16px rgba(91, 92, 230, 0.25);
        }
        .btn-lime {
            background: var(--lime);
            color: var(--lime-ink);
        }
        .btn-secondary {
            background: var(--white);
            color: var(--ink);
            border-color: var(--border);
        }
        .btn-ghost-light {
            background: rgba(255, 255, 255, 0.18);
            color: var(--white);
        }
        .btn-danger {
            background: var(--danger-soft);
            color: var(--danger);
            border-color: #F5C2C2;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-story { background: var(--lilac); color: #232576; }
        .badge-video { background: var(--peach-soft); color: #571F00; }
        .badge-channel { background: #E9F6F5; color: #0B4F4A; }
        .badge-published { background: var(--lime); color: var(--lime-ink); }
        .badge-draft { background: #EFECE6; color: var(--muted); }
        .badge-featured { background: var(--charcoal); color: var(--lime); }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 16px 20px;
            box-shadow: 0 6px 18px rgba(91, 92, 230, 0.06);
        }
        .stat-card.dark {
            background: var(--charcoal);
            color: var(--white);
            border-color: var(--charcoal);
        }
        .stat-label { font-size: 0.8rem; color: var(--muted); font-weight: 600; }
        .stat-card.dark .stat-label { color: rgba(255,255,255,0.72); }
        .stat-value { font-size: 1.7rem; font-weight: 800; margin-top: 4px; }
        .stat-card.dark .stat-value { color: var(--lime); }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full { grid-column: 1 / -1; }
        label { font-size: 0.86rem; font-weight: 600; color: var(--ink); }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="url"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 11px 14px;
            border-radius: 14px;
            border: 1.2px solid var(--border);
            background: var(--white);
            color: var(--ink);
            font-family: inherit;
            font-size: 0.94rem;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--indigo);
            box-shadow: 0 0 0 3px var(--lilac);
        }
        textarea { min-height: 140px; resize: vertical; }
        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 14px;
            background: var(--lilac-soft);
            border: 1px solid var(--border);
        }
        .checkbox-row input { width: 18px; height: 18px; accent-color: var(--indigo); }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        th, td {
            text-align: left;
            padding: 14px 12px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            background: var(--lilac-soft);
        }
        th:first-child { border-top-left-radius: 12px; }
        th:last-child { border-top-right-radius: 12px; }
        .actions-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .filter-bar {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .filter-bar .form-group { min-width: 180px; }
        @media (max-width: 720px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @auth
        @if(auth()->user()->role === 'admin')
            <header class="topbar">
                <div class="topbar-inner">
                    <a href="{{ route('admin.story.index') }}" class="brand" data-testid="admin-brand-link">
                        <span class="brand-dot"></span>
                        <span>Volver a Mí · Panel Admin</span>
                    </a>
                    <nav class="topbar-nav" aria-label="Secciones del panel admin">
                        <a
                            href="{{ route('admin.story.index') }}"
                            id="nav-admin-story"
                            data-testid="nav-admin-story"
                            class="topbar-tab {{ request()->routeIs('admin.story.*') ? 'active' : '' }}"
                        >
                            Historia del creador
                        </a>
                        <a
                            href="{{ route('admin.inspiration.index') }}"
                            id="nav-admin-inspiration"
                            data-testid="nav-admin-inspiration"
                            class="topbar-tab {{ request()->routeIs('admin.inspiration.*') ? 'active' : '' }}"
                        >
                            Canales y Videos
                        </a>
                        <a
                            href="{{ route('admin.quotes.index') }}"
                            id="nav-admin-quotes"
                            data-testid="nav-admin-quotes"
                            class="topbar-tab {{ request()->routeIs('admin.quotes.*') ? 'active' : '' }}"
                        >
                            Contenido del día
                        </a>
                        <a
                            href="{{ route('admin.community.index') }}"
                            id="nav-admin-community"
                            data-testid="nav-admin-community"
                            class="topbar-tab {{ request()->routeIs('admin.community.*') ? 'active' : '' }}"
                        >
                            Comunidad
                        </a>
                    </nav>
                    <div class="topbar-actions">
                        <span class="admin-pill" data-testid="admin-user-name">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit" id="btn-admin-logout" data-testid="btn-admin-logout" class="btn btn-ghost-light btn-sm">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </header>
        @endif
    @endauth

    <main class="container">
        @if (session('status'))
            <div class="alert alert-success" role="status" data-testid="flash-status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert" data-testid="validation-errors">
                <strong>Revisa los campos:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
