<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificación — Plataforma de Prácticas IPSS</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f6fa; font-family:system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937; line-height:1.55;">
    @php
        $rutaLogo = public_path('img/logo_ipss.png');
        $logoSrc = (isset($message) && is_file($rutaLogo))
            ? $message->embed($rutaLogo)
            : asset('img/logo_ipss.png');

        $badgeEstilos = match ($estadoNuevo) {
            'enviada' => 'background-color:#e0f2fe; color:#0369a1;',
            'en_revision' => 'background-color:#fef3c7; color:#92400e;',
            'con_observaciones' => 'background-color:#ffedd5; color:#c2410c;',
            'rechazada' => 'background-color:#fee2e2; color:#b91c1c;',
            'aprobada' => 'background-color:#d1fae5; color:#065f46;',
            default => 'background-color:#e5e7eb; color:#4b5563;',
        };
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f6fa; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:#ffffff; border:1px solid #e5e7eb; border-radius:10px; overflow:hidden;">
                    {{-- Encabezado Institucional IPSS --}}
                    <tr>
                        <td style="background-color:#0f3d6e; padding:10px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle" style="text-align:left;">
                                        <img src="{{ $logoSrc }}" alt="Instituto Profesional San Sebastián (IPSS)" height="58" style="display:block; height:58px; width:auto; border:0;">
                                    </td>
                                    <td valign="middle" style="text-align:right; color:#dbeafe; font-size:12px; font-weight:600; padding-left:12px;">
                                        Prácticas Profesionales y Titulación
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Cuerpo del mensaje --}}
                    <tr>
                        <td style="padding:26px 24px 20px 24px;">
                            <h1 style="margin:0 0 12px 0; font-size:18px; color:#0f3d6e;">
                                Hola {{ $destinatario->name }},
                            </h1>

                            <p style="margin:0 0 16px 0; font-size:14px; color:#374151;">
                                Te informamos que tu solicitud de práctica profesional ha sido actualizada en la plataforma institucional.
                            </p>

                            {{-- Tarjeta resumen de la solicitud --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:18px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; color:#374151;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="padding:4px 0; color:#6b7280; width:38%;"><strong>Solicitud:</strong></td>
                                                <td style="padding:4px 0; color:#111827;"><strong>#{{ $solicitud->id }}</strong></td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#6b7280;"><strong>Modalidad:</strong></td>
                                                <td style="padding:4px 0; color:#111827;">{{ $modalidadLegible }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#6b7280;"><strong>Período:</strong></td>
                                                <td style="padding:4px 0; color:#111827;">{{ $solicitud->anio }} — {{ $solicitud->trimestre }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0 2px 0; color:#6b7280;"><strong>Estado actual:</strong></td>
                                                <td style="padding:6px 0 2px 0;">
                                                    <span style="display:inline-block; padding:3px 10px; border-radius:999px; font-size:11px; font-weight:700; text-transform:uppercase; {{ $badgeEstilos }}">
                                                        {{ $etiquetaEstado }}
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if($motivo !== null && trim($motivo) !== '')
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#fef2f2; border:1px solid #fecaca; border-left:4px solid #b91c1c; border-radius:6px; margin-bottom:18px;">
                                    <tr>
                                        <td style="padding:12px 14px; font-size:13px; color:#991b1b;">
                                            <strong>Motivo u observación registrada:</strong><br>
                                            {{ $motivo }}
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @if($estadoNuevo === \App\Models\Solicitud::ESTADO_APROBADA)
                                @if($solicitud->esConvencional())
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#ecfdf5; border:1px solid #a7f3d0; border-left:4px solid #047857; border-radius:6px; margin-bottom:18px;">
                                        <tr>
                                            <td style="padding:12px 14px; font-size:13px; color:#065f46;">
                                                <strong>Carta de Presentación y Seguro Escolar emitida:</strong><br>
                                                Tu documento oficial en formato PDF ya se encuentra disponible para descarga segura dentro de tu panel de estudiante.
                                            </td>
                                        </tr>
                                    </table>
                                @elseif($solicitud->esConvalidacion())
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #0f3d6e; border-radius:6px; margin-bottom:18px;">
                                        <tr>
                                            <td style="padding:12px 14px; font-size:13px; color:#1e3a8a;">
                                                <strong>Recordatorio EVA — RTM Final:</strong><br>
                                                Tu Comprobante Oficial de Inscripción (PDF) ya está disponible en tu panel. Recuerda entregar tu informe <strong>RTM Final</strong> en el aula virtual EVA según el calendario académico (esta modalidad no requiere Seguro Escolar).
                                            </td>
                                        </tr>
                                    </table>
                                @else
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #0f3d6e; border-radius:6px; margin-bottom:18px;">
                                        <tr>
                                            <td style="padding:12px 14px; font-size:13px; color:#1e3a8a;">
                                                <strong>Comprobante de Inscripción disponible:</strong><br>
                                                Tu Comprobante Oficial de Inscripción (PDF) ya se encuentra disponible en tu panel. Recuerda mantener tu equipo de Taller de Integración conformado por <strong>2 a 3 integrantes</strong>.
                                            </td>
                                        </tr>
                                    </table>
                                @endif
                            @endif

                            {{-- Botón principal --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0 18px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $urlSolicitud }}" style="display:inline-block; background-color:#0f3d6e; color:#ffffff; text-decoration:none; font-weight:600; font-size:14px; padding:11px 22px; border-radius:6px;">
                                            Ver detalle de solicitud
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0; font-size:13px; color:#4b5563;">
                                Saludos cordiales,<br>
                                <strong>Coordinación de Prácticas Profesionales — IPSS</strong>
                            </p>
                        </td>
                    </tr>

                    {{-- Pie de correo en español --}}
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e5e7eb; padding:14px 24px; font-size:11.5px; color:#6b7280;">
                            <p style="margin:0 0 8px 0;">
                                Si tienes problemas al hacer clic en el botón «Ver detalle de solicitud», copia y pega la siguiente dirección en tu navegador:<br>
                                <a href="{{ $urlSolicitud }}" style="color:#0f3d6e; word-break:break-all;">{{ $urlSolicitud }}</a>
                            </p>
                            <p style="margin:0;">
                                Instituto Profesional San Sebastián (IPSS) — Plataforma de Gestión de Prácticas y Titulación. Mensaje automático, por favor no responder.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
