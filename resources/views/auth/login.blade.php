<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso Institucional — Plataforma de Prácticas IPSS</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f6fa; color: #1f2937; margin: 0; display: grid; place-items: center; min-height: 100vh; }
        .card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 2rem; width: 100%; max-width: 420px; box-shadow: 0 8px 24px rgba(15, 61, 110, 0.08); }
        h1 { font-size: 1.25rem; color: #0f3d6e; margin: 0 0 0.5rem 0; }
        p.subtitle { font-size: 0.9rem; color: #4b5563; margin: 0 0 1.5rem 0; }
        .btn-ms { display: block; width: 100%; text-align: center; background: #0f3d6e; color: #ffffff; text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 600; box-sizing: border-box; }
        .alert { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.75rem; border-radius: 6px; font-size: 0.875rem; margin-bottom: 1rem; }
        .divider { border-top: 1px solid #e5e7eb; margin: 1.5rem 0; padding-top: 1rem; font-size: 0.8rem; color: #6b7280; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem; }
        input { width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; margin-bottom: 0.85rem; box-sizing: border-box; }
        button.btn-local { width: 100%; background: #374151; color: #ffffff; border: 0; padding: 0.65rem 1rem; border-radius: 6px; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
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
</body>
</html>
