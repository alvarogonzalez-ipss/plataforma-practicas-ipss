<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Plataforma de Prácticas IPSS')</title>
    <link rel="icon" type="image/png" href="{{ asset('img/ico_ipss.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/ico_ipss.png') }}">
    <style>
        :root {
            --ipss-blue: #0f3d6e;
            --ipss-blue-dark: #0a2a4d;
            --bg-page: #f3f6fa;
            --border: #e5e7eb;
            --text: #1f2937;
            --muted: #6b7280;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg-page); color: var(--text); line-height: 1.5; -webkit-text-size-adjust: 100%; }
        img { max-width: 100%; }
        header.topbar { background: var(--ipss-blue); color: #fff; padding: 0.55rem 1.5rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1.25rem; }
        header.topbar a { color: #fff; text-decoration: none; font-weight: 600; }
        .topbar-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .topbar-menu { display: flex; flex: 1; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem 1rem; min-width: 0; }
        .menu-toggle { display: none; align-items: center; gap: 0.4rem; background: rgba(255, 255, 255, 0.14); color: #fff; border: 1px solid rgba(255, 255, 255, 0.35); border-radius: 6px; padding: 0.4rem 0.7rem; font: inherit; font-size: 0.85rem; font-weight: 600; cursor: pointer; }
        .menu-toggle:hover { background: rgba(255, 255, 255, 0.22); }
        .brand-link { display: inline-flex; align-items: center; gap: 0.75rem; min-width: 0; }
        .brand-logo { height: 44px; width: auto; display: block; flex-shrink: 0; }
        .brand-title { border-left: 1px solid rgba(255, 255, 255, 0.28); padding-left: 0.75rem; font-size: 0.95rem; font-weight: 600; letter-spacing: 0.01em; }
        nav.nav-links { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 1rem; font-size: 0.9rem; }
        nav.nav-links a { opacity: 0.92; padding: 0.2rem 0; }
        nav.nav-links a:hover { opacity: 1; text-decoration: underline; }
        .user-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 0.6rem 0.75rem; font-size: 0.85rem; }
        .user-meta-name { overflow-wrap: anywhere; }
        .container { max-width: 1120px; margin: 1.5rem auto; padding: 0 1rem; width: 100%; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; box-shadow: 0 2px 6px rgba(15, 61, 110, 0.04); min-width: 0; }
        .card h1, .card h2, .card h3 { margin-top: 0; color: var(--ipss-blue); line-height: 1.25; overflow-wrap: anywhere; }
        .card h1 { font-size: 1.45rem; }
        .card h2 { font-size: 1.2rem; }
        .card h3 { font-size: 1.05rem; }
        .card p, .card li { overflow-wrap: anywhere; }
        .page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.85rem 1rem; }
        .page-header-text { min-width: 0; flex: 1 1 260px; }
        .header-actions, .action-group, .table-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
        .kpi-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
        .kpi-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
        .kpi-card { margin-bottom: 0; padding: 1rem 0.75rem; text-align: center; display: flex; flex-direction: column; justify-content: center; }
        .kpi-label { color: var(--muted); font-size: 0.75rem; font-weight: 600; line-height: 1.25; }
        .kpi-value { font-size: 1.5rem; font-weight: 700; color: var(--ipss-blue); margin-top: 0.2rem; }
        .filter-form { align-items: end; }
        .span-2 { grid-column: span 2; }
        .filter-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; }
        .btn { display: inline-flex; align-items: center; justify-content: center; text-align: center; padding: 0.5rem 0.95rem; border-radius: 6px; border: 1px solid transparent; font-size: 0.875rem; font-weight: 600; text-decoration: none; cursor: pointer; line-height: 1.25; }
        .btn-primary { background: var(--ipss-blue); color: #fff; }
        .btn-primary:hover { background: var(--ipss-blue-dark); }
        .btn-secondary { background: #fff; color: var(--ipss-blue); border-color: #cbd5e1; }
        .btn-danger { background: #b91c1c; color: #fff; }
        .btn-success { background: #047857; color: #fff; }
        .btn-sm { padding: 0.4rem 0.7rem; font-size: 0.8rem; }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; overflow-wrap: anywhere; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; overflow-wrap: anywhere; }
        .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; overflow-wrap: anywhere; }
        .badge { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; white-space: nowrap; }
        .badge-enviada { background: #e0f2fe; color: #0369a1; }
        .badge-en_revision { background: #fef3c7; color: #92400e; }
        .badge-con_observaciones { background: #ffedd5; color: #c2410c; }
        .badge-rechazada { background: #fee2e2; color: #b91c1c; }
        .badge-aprobada { background: #d1fae5; color: #065f46; }
        .badge-anulada { background: #e5e7eb; color: #4b5563; }
        .badge-neutral { background: #e5e7eb; color: #374151; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { text-align: left; padding: 0.65rem 0.75rem; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { background: #f8fafc; color: #374151; font-weight: 600; white-space: nowrap; }
        .cell-content { min-width: 0; overflow-wrap: anywhere; }
        .estado-transicion { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.3rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem; }
        input[type="text"], input[type="email"], input[type="number"], input[type="password"], input[type="file"], select, textarea {
            width: 100%; max-width: 100%; padding: 0.5rem 0.65rem; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; font-size: 0.9rem; background: #fff;
        }
        .form-group { margin-bottom: 0.9rem; min-width: 0; }
        .muted { color: var(--muted); font-size: 0.85rem; }
        .pagination { display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center; }
        .pagination .page-item { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 0.35rem 0.7rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.85rem; text-decoration: none; color: var(--ipss-blue); background: #fff; }
        .pagination .page-item.active { background: var(--ipss-blue); border-color: var(--ipss-blue); color: #fff; font-weight: 700; }
        .pagination .page-item.disabled { color: #9ca3af; background: #f9fafb; }
        .timeline-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.5rem; margin: 0.75rem 0; }
        .timeline-step { padding: 0.5rem 0.65rem; border-radius: 6px; border: 1px solid var(--border); background: #f9fafb; font-size: 0.78rem; text-align: center; }
        .timeline-step.active { background: #dbeafe; border-color: #2563eb; color: #1e3a8a; font-weight: 700; }
        .timeline-step.done { background: #d1fae5; border-color: #10b981; color: #065f46; }
        .timeline-step.warn { background: #ffedd5; border-color: #f97316; color: #9a3412; font-weight: 700; }
        .timeline-step.fail { background: #fee2e2; border-color: #ef4444; color: #991b1b; font-weight: 700; }

        @media (max-width: 1024px) {
            .kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 900px) {
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .kpi-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 768px) {
            header.topbar { padding: 0.65rem 1rem; flex-direction: column; align-items: stretch; gap: 0; }
            .topbar-row { width: 100%; }
            .brand-logo { height: 36px; }
            .brand-title { font-size: 0.85rem; padding-left: 0.6rem; }
            .menu-toggle { display: inline-flex; }
            .topbar-menu { display: none; flex-direction: column; align-items: stretch; gap: 0.75rem; width: 100%; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid rgba(255, 255, 255, 0.2); }
            .topbar-menu.is-open { display: flex; }
            nav.nav-links { flex-direction: column; align-items: stretch; gap: 0.25rem; }
            nav.nav-links a { display: block; padding: 0.5rem 0.65rem; border-radius: 6px; background: rgba(255, 255, 255, 0.08); }
            .user-meta { justify-content: space-between; padding-top: 0.5rem; border-top: 1px solid rgba(255, 255, 255, 0.16); }

            .container { margin: 1rem auto; padding: 0 0.75rem; }
            .card { padding: 1rem; margin-bottom: 1rem; }
            .card .card { padding: 0.85rem; }
            .card h1 { font-size: 1.25rem; }
            .card h2 { font-size: 1.1rem; }
            .header-actions { width: 100%; }
            .header-actions .btn { flex: 1 1 auto; }
            .pagination { justify-content: center; }

            .table-mobile-cards { border: 0; }
            .table-mobile-cards thead { display: none; }
            .table-mobile-cards tbody { display: flex; flex-direction: column; gap: 0.75rem; }
            .table-mobile-cards tr { display: block; border: 1px solid var(--border); border-radius: 8px; background: #fff; padding: 0.25rem 0.85rem; box-shadow: 0 1px 3px rgba(15, 61, 110, 0.04); }
            .table-mobile-cards td { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9; text-align: right; overflow-wrap: anywhere; }
            .table-mobile-cards td:last-child { border-bottom: 0; }
            .table-mobile-cards td::before { content: attr(data-label); font-weight: 600; color: #475569; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.02em; text-align: left; flex: 0 0 auto; max-width: 44%; padding-top: 0.1rem; }
            .table-mobile-cards td > * { min-width: 0; }
            .table-mobile-cards td.td-actions { align-items: center; }
            .table-mobile-cards td.td-actions .table-actions { justify-content: flex-end; }
            .table-mobile-cards .estado-transicion { justify-content: flex-end; }
            .table-mobile-cards td[data-empty="true"] { display: block; text-align: center; padding: 1rem 0.5rem; }
            .table-mobile-cards td[data-empty="true"]::before { content: none; }
        }

        @media (max-width: 640px) {
            .grid-2 { grid-template-columns: 1fr; }
            .timeline-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .action-group .btn { flex: 1 1 auto; }
        }

        @media (max-width: 540px) {
            .grid-4 { grid-template-columns: 1fr; }
            .span-2 { grid-column: 1 / -1; }
            .filter-actions { grid-column: 1 / -1; }
            .filter-actions .btn { flex: 1; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.6rem; }
            .kpi-card { padding: 0.8rem 0.5rem; }
            .kpi-value { font-size: 1.3rem; }
            .brand-title { display: none; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-row">
            <a href="{{ route('dashboard') }}" class="brand-link">
                <img src="{{ asset('img/logo_ipss.png') }}" alt="Instituto Profesional San Sebastián (IPSS)" class="brand-logo">
                <span class="brand-title">Prácticas Profesionales</span>
            </a>
            @auth
                <button type="button" class="menu-toggle" id="topbar-menu-toggle" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="topbar-menu">
                    &#9776; Menú
                </button>
            @endauth
        </div>
        @auth
            <div class="topbar-menu" id="topbar-menu">
                <nav class="nav-links" aria-label="Navegación principal">
                    @if(auth()->user()->esEstudiante())
                        <a href="{{ route('estudiante.panel') }}">Mis Solicitudes</a>
                        <a href="{{ route('estudiante.solicitudes.create') }}">Nueva Postulación</a>
                        <a href="{{ route('estudiante.grupos.index') }}">Grupos Clínica</a>
                    @endif
                    @if(auth()->user()->tieneRol('coordinador', 'admin'))
                        <a href="{{ route('coordinador.panel') }}">Bandeja Revisión</a>
                        <a href="{{ route('coordinador.grupos.index') }}">Grupos Taller</a>
                    @endif
                    @if(auth()->user()->esSupervisor())
                        <a href="{{ route('supervisor.panel') }}">Supervisiones</a>
                    @endif
                    @if(auth()->user()->esAdmin())
                        <a href="{{ route('admin.panel') }}">Admin</a>
                        <a href="{{ route('admin.usuarios.index') }}">Usuarios</a>
                    @endif
                </nav>
                <div class="user-meta">
                    <span class="user-meta-name">{{ auth()->user()->name }} ({{ strtoupper(auth()->user()->rol) }})</span>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                    </form>
                </div>
            </div>
        @endauth
    </header>

    <main class="container">
        @if (session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                <strong>Revisa los siguientes puntos:</strong>
                <ul style="margin: 0.4rem 0 0 1.2rem; padding: 0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @auth
        <script>
            (function () {
                const toggle = document.getElementById('topbar-menu-toggle');
                const menu = document.getElementById('topbar-menu');
                if (!toggle || !menu) {
                    return;
                }
                toggle.addEventListener('click', function () {
                    const expanded = menu.classList.toggle('is-open');
                    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                });
            })();
        </script>
    @endauth
</body>
</html>
