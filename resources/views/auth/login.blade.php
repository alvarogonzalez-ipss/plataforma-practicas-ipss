<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso Institucional — Plataforma de Prácticas IPSS</title>
    <link rel="icon" type="image/png" href="{{ asset('img/ico_ipss.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/ico_ipss.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f6fa; color: #1f2937; margin: 0; min-height: 100vh; display: flex; flex-direction: column; -webkit-text-size-adjust: 100%; }
        img { max-width: 100%; }
        header.topbar { background: #0f3d6e; color: #ffffff; padding: 0.6rem 1.5rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1rem; }
        header.topbar a { color: #ffffff; text-decoration: none; }
        .brand-link { display: inline-flex; align-items: center; gap: 0.75rem; min-width: 0; }
        .brand-logo { height: 44px; width: auto; display: block; flex-shrink: 0; }
        .brand-title { border-left: 1px solid rgba(255, 255, 255, 0.28); padding-left: 0.75rem; font-size: 0.95rem; font-weight: 600; }
        .back-link { font-size: 0.875rem; opacity: 0.9; white-space: nowrap; }
        .back-link:hover { opacity: 1; text-decoration: underline; }
        .login-wrapper { flex: 1; display: grid; place-items: center; padding: 2rem 1rem; }
        .card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 2rem; width: 100%; max-width: 420px; box-shadow: 0 8px 24px rgba(15, 61, 110, 0.08); }
        h1 { font-size: 1.25rem; color: #0f3d6e; margin: 0 0 0.5rem 0; }
        p.subtitle { font-size: 0.9rem; color: #4b5563; margin: 0 0 1.5rem 0; }
        .btn-ms { display: block; width: 100%; text-align: center; background: #0f3d6e; color: #ffffff; text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; box-sizing: border-box; }
        .alert { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.75rem; border-radius: 6px; font-size: 0.875rem; margin-bottom: 1rem; overflow-wrap: anywhere; }
        .divider { border-top: 1px solid #e5e7eb; margin: 1.5rem 0; padding-top: 1rem; font-size: 0.8rem; color: #6b7280; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem; }
        input { width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; margin-bottom: 0.85rem; box-sizing: border-box; font: inherit; }
        button.btn-local { width: 100%; background: #374151; color: #ffffff; border: 0; padding: 0.65rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer; }

        @media (max-width: 540px) {
            header.topbar { padding: 0.65rem 1rem; }
            .brand-logo { height: 36px; }
            .brand-title { display: none; }
            .login-wrapper { padding: 1.25rem 0.85rem; align-items: start; }
            .card { padding: 1.35rem; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('img/logo_ipss.png') }}" alt="Instituto Profesional San Sebastián (IPSS)" class="brand-logo">
            <span class="brand-title">Prácticas Profesionales</span>
        </a>
        <a href="{{ url('/') }}" class="back-link">&larr; Volver al inicio</a>
    </header>

    <div class="login-wrapper">
    <main class="card">
        <h1>Plataforma de Prácticas IPSS</h1>
        <p class="subtitle">Inicia sesión con tu cuenta institucional Microsoft 365 (@ipss.cl).</p>

        @if ($errors->any())
            <div class="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <a href="{{ route('auth.microsoft.redirect') }}" class="btn-ms">
            Ingresar con Microsoft 365
        </a>

        @if ($permiteLoginLocal)
            <div class="divider">Acceso rápido de desarrollo local</div>
            <form method="POST" action="{{ route('login.local') }}">
                @csrf
                <label for="email">Correo institucional</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">

                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">

                <button type="submit" class="btn-local">Ingresar en modo local</button>
            </form>
        @endif
    </main>
    </div>
</body>
</html>
