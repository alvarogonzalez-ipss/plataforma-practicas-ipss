<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Inscripción y Aprobación — IPSS</title>
    <style>
        @page { margin: 30px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.5; color: #1f2937; }
        .header-banner { background-color: #0f3d6e; color: #ffffff; padding: 4px 16px; border-radius: 4px; margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-logo-cell { width: 48%; vertical-align: middle; }
        .header-logo { height: 68px; width: auto; display: block; }
        .header-meta-cell { width: 52%; text-align: right; vertical-align: middle; }
        .header-title { font-size: 14px; font-weight: bold; color: #ffffff; margin: 0; }
        .header-unit { font-size: 10px; font-weight: bold; color: #ffffff; margin: 0; }
        .header-subtitle { font-size: 9px; color: #dbeafe; margin: 2px 0 0 0; }
        .meta-bar { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta-bar td { font-size: 10px; color: #374151; padding: 4px 0; }
        .meta-bar td.right { text-align: right; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; color: #111827; margin: 12px 0 16px 0; }
        .section-title { font-size: 11px; font-weight: bold; color: #0f3d6e; background-color: #f3f6fa; padding: 5px 8px; border-left: 3px solid #0f3d6e; margin: 14px 0 8px 0; }
        table.info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.info-table th, table.info-table td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        table.info-table th { width: 32%; background-color: #f9fafb; font-weight: bold; color: #374151; }
        .notice-box { border: 1px solid #bfdbfe; background-color: #eff6ff; color: #1e3a8a; padding: 10px 12px; margin-top: 14px; font-size: 10px; }
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 6px; font-size: 9px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    @php
        $rutaLogo = is_file(public_path('img/logo_ipss.png'))
            ? public_path('img/logo_ipss.png')
            : resource_path('img/logo_ipss.png');
        $logoDataUri = is_file($rutaLogo)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($rutaLogo))
            : null;
    @endphp

    <div class="header-banner">
        <table class="header-table">
            <tr>
                <td class="header-logo-cell">
                    @if($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Instituto Profesional San Sebastián (IPSS)" class="header-logo">
                    @else
                        <p class="header-title">INSTITUTO PROFESIONAL SAN SEBASTIÁN (IPSS)</p>
                    @endif
                </td>
                <td class="header-meta-cell">
                    <p class="header-unit">Coordinación de Prácticas Profesionales y Titulación</p>
                    <p class="header-subtitle">Dirección Académica — Instituto Profesional San Sebastián</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Folio:</strong> {{ $folio }}</td>
            <td class="right"><strong>Fecha de emisión:</strong> {{ $fechaEmision }}</td>
        </tr>
        <tr>
            <td><strong>Período Académico:</strong> {{ $solicitud->anio }} — {{ $solicitud->trimestre }}</td>
            <td class="right"><strong>Modalidad:</strong> {{ strtoupper(str_replace('_', ' ', $solicitud->modalidad)) }}</td>
        </tr>
    </table>

    <div class="doc-title">Comprobante Oficial de Inscripción y Aprobación</div>

    <p>
        El <strong>Instituto Profesional San Sebastián (IPSS)</strong> certifica que la postulación de Práctica
        Profesional del estudiante individualizado a continuación ha sido <strong>APROBADA</strong> conforme al
        reglamento académico vigente y articulada con la asignatura <strong>Taller de Integración</strong>.
    </p>

    <div class="section-title">1. Antecedentes del Estudiante</div>
    <table class="info-table">
        <tr><th>Nombre Completo</th><td>{{ $estudiante->name }}</td></tr>
        <tr><th>RUT</th><td>{{ $estudiante->rut ?? 'No registrado' }}</td></tr>
        <tr><th>Correo Institucional</th><td>{{ $estudiante->email }}</td></tr>
        <tr><th>Carrera</th><td>{{ $estudiante->carrera ?? 'No especificada' }}</td></tr>
        <tr><th>Modalidad Taller</th><td>{{ ucfirst($solicitud->modalidad_taller) }}</td></tr>
    </table>

    <div class="section-title">2. Detalles de la Modalidad Aprobada</div>
    <table class="info-table">
        @if($solicitud->esConvalidacion())
            <tr><th>Empresa / Empleador</th><td>{{ $solicitud->empresa_nombre }} ({{ $solicitud->empresa_rut ?? 'Sin RUT' }})</td></tr>
            <tr><th>Experiencia Acreditada</th><td>{{ $solicitud->meses_experiencia_declarados }} meses continuos</td></tr>
            <tr><th>Seguro Escolar</th><td>No aplica (Modalidad Convalidación)</td></tr>
        @elseif($solicitud->esClinicaTecnologica())
            <tr><th>Modalidad Interna</th><td>Clínica Tecnológica IPSS (sin empresa externa)</td></tr>
            <tr><th>Grupo Taller</th><td>{{ $grupo ? $grupo->nombre_grupo.' ('.ucfirst(str_replace('_', ' ', $grupo->estado_grupo)).')' : 'Pendiente de conformación (2 a 3 integrantes)' }}</td></tr>
            @if($grupo)
                <tr><th>Integrantes del Equipo</th><td>{{ $grupo->estudiantes->pluck('name')->join(', ') }}</td></tr>
            @endif
            <tr><th>Seguro Escolar</th><td>No aplica</td></tr>
        @else
            <tr><th>Empresa</th><td>{{ $solicitud->empresa_nombre }}</td></tr>
            <tr><th>Horas Requeridas</th><td>{{ $solicitud->horas_requeridas }} horas</td></tr>
        @endif
        <tr><th>Supervisor Académico</th><td>{{ $solicitud->supervisor?->name ?? 'Por asignar' }}</td></tr>
        <tr><th>Coordinador Validador</th><td>{{ $revisor?->name ?? 'Coordinación IPSS' }}</td></tr>
    </table>

    @if($solicitud->esConvalidacion())
        <div class="notice-box">
            <strong>Recordatorio EVA — RTM Final:</strong><br>
            Se encuentra habilitado el recordatorio en plataforma EVA para la entrega oportuna de tu informe
            <strong>RTM Final</strong> en las fechas establecidas por tu coordinación académica.
        </div>
    @elseif($solicitud->esClinicaTecnologica())
        <div class="notice-box">
            <strong>Articulación Taller de Integración:</strong><br>
            Recuerda que tu equipo de Taller de Integración en Clínica Tecnológica debe mantenerse conformado
            estrictamente por <strong>mínimo 2 y máximo 3 integrantes</strong> para su validación final.
        </div>
    @endif

    <div class="footer">
        Documento emitido electrónicamente por la Plataforma de Gestión de Prácticas IPSS — Solicitud #{{ $solicitud->id }}
    </div>
</body>
</html>
