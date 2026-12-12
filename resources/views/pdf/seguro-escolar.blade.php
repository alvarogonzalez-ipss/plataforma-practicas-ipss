<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Carta de Presentación y Seguro Escolar — IPSS</title>
    <style>
        @page {
            margin: 26px 38px;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #1f2937;
        }
        .header {
            border-bottom: 2px solid #0f3d6e;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f3d6e;
            margin: 0;
        }
        .header-subtitle {
            font-size: 9.5px;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .meta-bar {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .meta-bar td {
            font-size: 9.5px;
            color: #374151;
            padding: 3px 0;
        }
        .meta-bar td.right {
            text-align: right;
        }
        .doc-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #111827;
            margin: 8px 0 10px 0;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #0f3d6e;
            background-color: #f3f6fa;
            padding: 4px 8px;
            border-left: 3px solid #0f3d6e;
            margin: 10px 0 6px 0;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.info-table th,
        table.info-table td {
            border: 1px solid #d1d5db;
            padding: 4.5px 7px;
            text-align: left;
            vertical-align: top;
        }
        table.info-table th {
            width: 32%;
            background-color: #f9fafb;
            font-weight: bold;
            color: #374151;
        }
        .legal-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 10px;
            margin-top: 10px;
            font-size: 9.5px;
        }
        .signatures {
            width: 100%;
            margin-top: 28px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 16px;
        }
        .signature-line {
            border-top: 1px solid #374151;
            padding-top: 4px;
            font-size: 9.5px;
        }
        .footer {
            margin-top: 16px;
            border-top: 1px solid #e5e7eb;
            padding-top: 5px;
            font-size: 8.5px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="header-title">INSTITUTO PROFESIONAL SAN SEBASTIÁN (IPSS)</p>
        <p class="header-subtitle">Coordinación de Prácticas Profesionales y Titulación — Dirección Académica</p>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Folio:</strong> {{ $folio }}</td>
            <td class="right"><strong>Fecha de emisión:</strong> {{ $fechaEmision }}</td>
        </tr>
        <tr>
            <td><strong>Período Académico:</strong> {{ $solicitud->anio }} — {{ $solicitud->trimestre }}</td>
            <td class="right"><strong>Modalidad:</strong> Práctica Profesional Convencional</td>
        </tr>
    </table>

    <div class="doc-title">Carta de Presentación y Certificado de Seguro Escolar</div>

    <p>
        Por medio del presente documento, el <strong>Instituto Profesional San Sebastián (IPSS)</strong> presenta y
        autoriza formalmente la realización de la <strong>Práctica Profesional</strong> del estudiante individualizado a
        continuación, quien ha cumplido con los requisitos académicos y reglamentarios establecidos para la modalidad
        convencional.
    </p>

    <div class="section-title">1. Antecedentes del Estudiante</div>
    <table class="info-table">
        <tr>
            <th>Nombre Completo</th>
            <td>{{ $estudiante->name }}</td>
        </tr>
        <tr>
            <th>RUT</th>
            <td>{{ $estudiante->rut ?? 'No registrado' }}</td>
        </tr>
        <tr>
            <th>Correo Institucional</th>
            <td>{{ $estudiante->email }}</td>
        </tr>
        <tr>
            <th>Carrera</th>
            <td>{{ $estudiante->carrera ?? 'No especificada' }}</td>
        </tr>
        <tr>
            <th>Nivel Formativo</th>
            <td>
                @switch($estudiante->nivel_formativo)
                    @case('tecnico') Técnico @break
                    @case('ingenieria') Ingeniería @break
                    @default No especificado
                @endswitch
            </td>
        </tr>
    </table>

    <div class="section-title">2. Antecedentes del Centro de Práctica</div>
    <table class="info-table">
        <tr>
            <th>Razón Social / Empresa</th>
            <td>{{ $solicitud->empresa_nombre }}</td>
        </tr>
        <tr>
            <th>RUT Empresa</th>
            <td>{{ $solicitud->empresa_rut ?? 'No informado' }}</td>
        </tr>
        <tr>
            <th>Supervisor en Empresa</th>
            <td>{{ $solicitud->supervisor_empresa_nombre }}</td>
        </tr>
        <tr>
            <th>Contacto Supervisor</th>
            <td>
                {{ $solicitud->supervisor_empresa_email }}
                @if($solicitud->supervisor_empresa_telefono)
                    — {{ $solicitud->supervisor_empresa_telefono }}
                @endif
            </td>
        </tr>
        <tr>
            <th>Carga Horaria Autorizada</th>
            <td>{{ $solicitud->horas_requeridas }} horas cronológicas (Modalidad Taller: Individual)</td>
        </tr>
        @if($solicitud->funciones_declaradas)
            <tr>
                <th>Funciones Declaradas</th>
                <td>{{ $solicitud->funciones_declaradas }}</td>
            </tr>
        @endif
    </table>

    <div class="legal-box">
        <strong>Cobertura de Seguro Escolar (Ley N° 16.744 — D.S. N° 313):</strong><br>
        Se deja constancia de que el estudiante se encuentra cubierto por el Seguro Escolar contra accidentes que
        sufra a causa o con ocasión de sus estudios o en la realización de su Práctica Profesional, así como los
        accidentes de trayecto directo entre su domicilio y el centro de práctica autorizado, vigente exclusivamente
        durante el período formalmente aprobado por la institución.
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line">
                    <strong>{{ $revisor?->name ?? 'Coordinación de Prácticas IPSS' }}</strong><br>
                    Coordinador(a) de Prácticas Profesionales<br>
                    Instituto Profesional San Sebastián
                </div>
            </td>
            <td>
                <div class="signature-line">
                    <strong>{{ $solicitud->supervisor_empresa_nombre }}</strong><br>
                    Supervisor(a) Centro de Práctica<br>
                    {{ $solicitud->empresa_nombre }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Documento emitido electrónicamente por la Plataforma de Gestión de Prácticas IPSS — Solicitud #{{ $solicitud->id }}
    </div>
</body>
</html>
