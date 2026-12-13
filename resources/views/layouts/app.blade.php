<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Plataforma de Prácticas IPSS')</title>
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
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg-page); color: var(--text); line-height: 1.5; }
        header.topbar { background: var(--ipss-blue); color: #fff; padding: 0.55rem 1.5rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        header.topbar a { color: #fff; text-decoration: none; font-weight: 600; }
        .brand-link { display: inline-flex; align-items: center; gap: 0.75rem; }
        .brand-logo { height: 44px; width: auto; display: block; }
        .brand-title { border-left: 1px solid rgba(255, 255, 255, 0.28); padding-left: 0.75rem; font-size: 0.95rem; font-weight: 600; letter-spacing: 0.01em; }
        nav.nav-links { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; font-size: 0.9rem; }
        nav.nav-links a { opacity: 0.9; }
        nav.nav-links a:hover { opacity: 1; text-decoration: underline; }
        .user-meta { display: flex; align-items: center; gap: 0.75rem; font-size: 0.85rem; }
        .container { max-width: 1120px; margin: 1.5rem auto; padding: 0 1rem; }
        .card { background: #fff; border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; box-shadow: 0 2px 6px rgba(15, 61, 110, 0.04); }
        .card h1, .card h2, .card h3 { margin-top: 0; color: var(--ipss-blue); }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 0.75rem; }
        .btn { display: inline-block; padding: 0.5rem 0.95rem; border-radius: 6px; border: 1px solid transparent; font-size: 0.875rem; font-weight: 600; text-decoration: none; cursor: pointer; }
        .btn-primary { background: var(--ipss-blue); color: #fff; }
        .btn-primary:hover { background: var(--ipss-blue-dark); }
        .btn-secondary { background: #fff; color: var(--ipss-blue); border-color: #cbd5e1; }
        .btn-danger { background: #b91c1c; color: #fff; }
        .btn-success { background: #047857; color: #fff; }
        .btn-sm { padding: 0.35rem 0.65rem; font-size: 0.8rem; }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .badge { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .badge-enviada { background: #e0f2fe; color: #0369a1; }
        .badge-en_revision { background: #fef3c7; color: #92400e; }
        .badge-con_observaciones { background: #ffedd5; color: #c2410c; }
        .badge-rechazada { background: #fee2e2; color: #b91c1c; }
        .badge-aprobada { background: #d1fae5; color: #065f46; }
        .badge-anulada { background: #e5e7eb; color: #4b5563; }
        .badge-neutral { background: #e5e7eb; color: #374151; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { text-align: left; padding: 0.65rem 0.75rem; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { background: #f8fafc; color: #374151; font-weight: 600; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem; }
        input[type="text"], input[type="email"], input[type="number"], input[type="password"], input[type="file"], select, textarea {
            width: 100%; padding: 0.5rem 0.65rem; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; font-size: 0.9rem; background: #fff;
        }
        .form-group { margin-bottom: 0.9rem; }
        .muted { color: var(--muted); font-size: 0.85rem; }
        .pagination { display: flex; flex-wrap: wrap; gap: 0.35rem; align-items: center; }
        .pagination .page-item { display: inline-block; padding: 0.35rem 0.7rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.85rem; text-decoration: none; color: var(--ipss-blue); background: #fff; }
        .pagination .page-item.active { background: var(--ipss-blue); border-color: var(--ipss-blue); color: #fff; font-weight: 700; }
        .pagination .page-item.disabled { color: #9ca3af; background: #f9fafb; }
        .timeline-steps { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.75rem 0; }
        .timeline-step { flex: 1; min-width: 120px; padding: 0.5rem 0.65rem; border-radius: 6px; border: 1px solid var(--border); background: #f9fafb; font-size: 0.78rem; text-align: center; }
        .timeline-step.active { background: #dbeafe; border-color: #2563eb; color: #1e3a8a; font-weight: 700; }
        .timeline-step.done { background: #d1fae5; border-color: #10b981; color: #065f46; }
        .timeline-step.warn { background: #ffedd5; border-color: #f97316; color: #9a3412; font-weight: 700; }
        .timeline-step.fail { background: #fee2e2; border-color: #ef4444; color: #991b1b; font-weight: 700; }
    </style>
</head>
<body>
    <header class="topbar">
        <div>
            <a href="{{ route('dashboard') }}" class="brand-link">
                <img src="{{ asset('img/logo_ipss.png') }}" alt="Instituto Profesional San Sebastián (IPSS)" class="brand-logo">
                <span class="brand-title">Prácticas Profesionales</span>
            </a>
        </div>
        @auth
            <nav class="nav-links">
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
                <span>{{ auth()->user()->name }} ({{ strtoupper(auth()->user()->rol) }})</span>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                </form>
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
</body>
</html>
