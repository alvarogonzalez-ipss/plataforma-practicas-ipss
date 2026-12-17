<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plataforma de Gestión de Prácticas y Titulación — IPSS</title>
    <link rel="icon" type="image/png" href="{{ asset('img/ico_ipss.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/ico_ipss.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f3f6fa; color: #1f2937; line-height: 1.55; -webkit-text-size-adjust: 100%; }
        img { max-width: 100%; }
        header.hero-nav { background: #0f3d6e; color: #ffffff; padding: 0.6rem 2rem; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem 1rem; }
        header.hero-nav .brand { display: inline-flex; align-items: center; gap: 0.85rem; color: #ffffff; text-decoration: none; min-width: 0; }
        header.hero-nav .brand-logo { height: 46px; width: auto; display: block; flex-shrink: 0; }
        header.hero-nav .brand-title { border-left: 1px solid rgba(255, 255, 255, 0.28); padding-left: 0.85rem; font-weight: 600; font-size: 0.98rem; letter-spacing: 0.01em; }
        .btn { display: inline-flex; align-items: center; justify-content: center; text-align: center; padding: 0.6rem 1.15rem; border-radius: 6px; font-weight: 600; text-decoration: none; font-size: 0.92rem; line-height: 1.25; }
        .btn-white { background: #ffffff; color: #0f3d6e; }
        .btn-primary { background: #0f3d6e; color: #ffffff; }
        .btn-primary:hover { background: #0a2a4d; }
        main { max-width: 1080px; margin: 2rem auto; padding: 0 1.25rem; }
        .hero { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 2rem; margin-bottom: 1.75rem; box-shadow: 0 4px 16px rgba(15, 61, 110, 0.06); }
        .hero h1 { margin: 0 0 0.75rem 0; color: #0f3d6e; font-size: 1.75rem; line-height: 1.25; }
        .hero p { margin: 0 0 1.25rem 0; color: #4b5563; max-width: 720px; }
        .grid-3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 1.35rem; }
        .card h2 { margin: 0 0 0.5rem 0; font-size: 1.1rem; color: #0f3d6e; }
        .card p { margin: 0; font-size: 0.92rem; color: #4b5563; }
        .pill { display: inline-block; background: #e0f2fe; color: #0369a1; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 999px; margin-bottom: 0.6rem; text-transform: uppercase; }
        footer { text-align: center; color: #6b7280; font-size: 0.85rem; padding: 1.5rem 1rem 2rem; }

        @media (max-width: 640px) {
            header.hero-nav { padding: 0.65rem 1rem; }
            header.hero-nav .brand-logo { height: 36px; }
            header.hero-nav .brand-title { display: none; }
            header.hero-nav .btn-white { padding: 0.45rem 0.85rem; font-size: 0.84rem; }
            main { margin: 1.25rem auto; padding: 0 0.85rem; }
            .hero { padding: 1.25rem; margin-bottom: 1.25rem; }
            .hero h1 { font-size: 1.35rem; }
            .hero .btn-primary { width: 100%; }
            .card { padding: 1.1rem; }
        }
    </style>
</head>
<body>
    <header class="hero-nav">
        <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('img/logo_ipss.png') }}" alt="Instituto Profesional San Sebastián (IPSS)" class="brand-logo">
            <span class="brand-title">Prácticas y Titulación</span>
        </a>
        <div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-white">Ir a mi Panel</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-white">Ingresar con Microsoft 365</a>
            @endauth
        </div>
    </header>

    <main>
        <section class="hero">
            <h1>Plataforma de Gestión de Prácticas Profesionales</h1>
            <p>
                Sistema centralizado para la postulación, validación documental privada y trazabilidad en tiempo real
                de las prácticas profesionales del IPSS y su articulación con la asignatura <strong>Taller de Integración</strong>
                (Trimestre 1 carreras técnicas y Trimestre 3 ingenierías).
            </p>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Entrar a mi Panel ({{ ucfirst(auth()->user()->rol) }})</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Iniciar Sesión Institucional (@ipss.cl)</a>
            @endauth
        </section>

        <section class="grid-3">
            <article class="card">
                <span class="pill">Modalidad 1</span>
                <h2>Práctica Convencional</h2>
                <p>
                    Registro de empresa receptora, supervisor y <strong>360 horas</strong> con ficha firmada en PDF.
                    Al aprobarse emite automáticamente el <strong>Seguro Escolar</strong> y asigna Taller individual.
                </p>
            </article>

            <article class="card">
                <span class="pill">Modalidad 2</span>
                <h2>Convalidación Laboral</h2>
                <p>
                    Acreditación de experiencia laboral o emprendimiento (<strong>mínimo 12 meses</strong>) con
                    certificado y RTM inicial. Activa recordatorio de RTM final en EVA con Taller individual.
                </p>
            </article>

            <article class="card">
                <span class="pill">Modalidad 3</span>
                <h2>Clínica Tecnológica</h2>
                <p>
                    Postulación interna sin empresa externa, habilitando la conformación de equipos en Taller de
                    Integración de <strong>2 a 3 integrantes</strong>.
                </p>
            </article>
        </section>
    </main>

    <footer>
        Instituto Profesional San Sebastián (IPSS) — Resguardo documental privado conforme a ISO/IEC 25010.
    </footer>
</body>
</html>
