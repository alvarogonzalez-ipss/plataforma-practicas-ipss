<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\SolicitudEstadoActualizadoNotification;
use App\Services\DocumentoPrivadoService;
use App\Services\GrupoTallerService;
use App\Services\SolicitudService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComprobantesYNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_aprobacion_convalidacion_y_clinica_emite_comprobante_pdf_privado_y_notifica(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');
        Notification::fake();

        $solicitudService = app(SolicitudService::class);
        $documentoService = app(DocumentoPrivadoService::class);
        $grupoService = app(GrupoTallerService::class);

        $coordinador = User::factory()->coordinador()->create();
        $estConvalidacion = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create();
        $estClinica1 = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create();
        $estClinica2 = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create();

        // 1. Convalidación aprobada -> genera comprobante PDF privado + notifica correo/BD + sin Seguro Escolar
        $solConv = $solicitudService->crearSolicitud($estConvalidacion, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
            'empresa_nombre' => 'TechCorp Chile S.A.',
            'meses_experiencia_declarados' => 16,
        ], [
            DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD => UploadedFile::fake()->createWithContent('ant.pdf', "%PDF-1.4\n%%EOF"),
            DocumentoSolicitud::TIPO_RTM_INICIAL => UploadedFile::fake()->createWithContent('rtm.pdf', "%PDF-1.4\n%%EOF"),
        ]);

        $solicitudService->transicionarEstado($solConv, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solConv = $solicitudService->transicionarEstado($solConv, $coordinador, Solicitud::ESTADO_APROBADA);

        $comprobanteConv = $solConv->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION)
            ->firstOrFail();

        $this->assertTrue($comprobanteConv->existeEnDiscoPrivado());
        $this->assertStringStartsWith('%PDF-', $documentoService->obtenerContenido($comprobanteConv));
        $this->assertFalse($solConv->seguro_escolar_emitido);
        $this->assertTrue($solConv->recordatorio_eva_enviado);

        Notification::assertSentTo(
            $estConvalidacion,
            SolicitudEstadoActualizadoNotification::class,
            fn (SolicitudEstadoActualizadoNotification $notif) => $notif->estadoNuevo === Solicitud::ESTADO_APROBADA
        );

        // 2. Clínica Tecnológica aprobada con grupo de 2 integrantes -> emite comprobante PDF privado
        $solClin1 = $solicitudService->crearSolicitud($estClinica1, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);
        $solClin2 = $solicitudService->crearSolicitud($estClinica2, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        $grupo = $grupoService->crearGrupo($solClin1, 'Equipo Comprobante TI');
        $grupoService->unirseAGrupo($grupo, $solClin2);
        $this->assertSame(GrupoTaller::ESTADO_EN_FORMACION, $grupo->fresh()->estado_grupo);

        $solicitudService->transicionarEstado($solClin1, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solClin1 = $solicitudService->transicionarEstado($solClin1, $coordinador, Solicitud::ESTADO_APROBADA);

        $comprobanteClin = $solClin1->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION)
            ->firstOrFail();

        $this->assertTrue($comprobanteClin->existeEnDiscoPrivado());
        $this->assertStringStartsWith('%PDF-', $documentoService->obtenerContenido($comprobanteClin));
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_notificaciones_in_app_se_persisten_en_bd_se_muestran_en_panel_y_se_marcan_leidas(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);

        $solicitudService = app(SolicitudService::class);
        $estudiante = User::factory()->estudiante()->create();
        $coordinador = User::factory()->coordinador()->create();

        $solicitud = $solicitudService->crearSolicitud($estudiante, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        // Coordinador observa -> guarda notificación real en tabla `notifications`
        $solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solicitudService->transicionarEstado(
            $solicitud,
            $coordinador,
            Solicitud::ESTADO_CON_OBSERVACIONES,
            'Detallar objetivos del proyecto en Clínica.'
        );

        $this->assertSame(2, $estudiante->fresh()->unreadNotifications()->count());

        $this->actingAs($estudiante)
            ->get(route('estudiante.panel'))
            ->assertOk()
            ->assertSee('Notificaciones recientes (2)')
            ->assertSee('Detallar objetivos del proyecto en Clínica.');

        $this->post(route('notificaciones.leer'))
            ->assertRedirect();

        $this->assertSame(0, $estudiante->fresh()->unreadNotifications()->count());
    }

    public function test_panel_estudiante_enlaza_siempre_la_ultima_version_del_comprobante_y_seguro(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Notification::fake();

        $solicitudService = app(SolicitudService::class);
        $documentoService = app(DocumentoPrivadoService::class);

        $estudiante = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create();
        $coordinador = User::factory()->coordinador()->create();

        $solicitud = $solicitudService->crearSolicitud($estudiante, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        // Simular una v1 previa (ej. adjunta o antigua) antes de aprobar
        $docV1 = $documentoService->almacenarContenidoPdf(
            $solicitud,
            $estudiante,
            DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION,
            'comprobante_antiguo.pdf',
            "%PDF-1.4\n%%EOF"
        );

        $solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solicitud = $solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_APROBADA);

        $docV2 = $solicitud->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION)
            ->orderByDesc('version')
            ->firstOrFail();

        $this->assertSame(2, $docV2->version);
        $this->assertNotSame($docV1->id, $docV2->id);

        $this->actingAs($estudiante)
            ->get(route('estudiante.panel'))
            ->assertOk()
            ->assertSee(route('documentos.descargar', $docV2), false)
            ->assertDontSee(route('documentos.descargar', $docV1), false);
    }

    public function test_correo_notificacion_y_plantillas_pdf_incluyen_logo_institucional_ipss_en_espanol(): void
    {
        $estudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create([
            'name' => 'Camila Prueba IPSS',
            'carrera' => 'Técnico en Programación',
        ]);
        $coordinador = User::factory()->coordinador()->create();

        $solicitud = Solicitud::create([
            'estudiante_id' => $estudiante->id,
            'revisado_por' => $coordinador->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'estado' => Solicitud::ESTADO_APROBADA,
            'empresa_nombre' => 'Servicios TI SpA',
            'empresa_rut' => '76.111.222-8',
            'supervisor_empresa_nombre' => 'Mario Rojas',
            'supervisor_empresa_email' => 'mrojas@serviciosti.cl',
            'fecha_envio' => now(),
            'fecha_resolucion' => now(),
        ]);

        $notificacion = new SolicitudEstadoActualizadoNotification(
            $solicitud,
            Solicitud::ESTADO_EN_REVISION,
            Solicitud::ESTADO_APROBADA
        );

        $htmlCorreo = (string) $notificacion->toMail($estudiante)->render();

        $this->assertStringContainsString('#0f3d6e', $htmlCorreo);
        $this->assertStringContainsString('alt="Instituto Profesional San Sebastián (IPSS)"', $htmlCorreo);
        $this->assertMatchesRegularExpression('/src="(cid:[^"]+|data:image\/png;base64,[^"]+|[^"]*logo_ipss\.png)"/s', $htmlCorreo);
        $this->assertStringContainsString('Hola Camila Prueba IPSS', $htmlCorreo);
        $this->assertStringContainsString('Carta de Presentación y Seguro Escolar emitida', $htmlCorreo);
        $this->assertStringContainsString('Saludos cordiales', $htmlCorreo);
        $this->assertStringNotContainsString('Regards', $htmlCorreo);

        $htmlSeguro = view('pdf.seguro-escolar', [
            'solicitud' => $solicitud,
            'estudiante' => $estudiante,
            'revisor' => $coordinador,
            'folio' => 'IPSS-SEG-2026-T1-00001',
            'fechaEmision' => '17/12/2026',
        ])->render();

        $this->assertStringContainsString('data:image/png;base64,', $htmlSeguro);
        $this->assertStringContainsString('header-banner', $htmlSeguro);

        $htmlComprobante = view('pdf.comprobante-inscripcion', [
            'solicitud' => $solicitud,
            'estudiante' => $estudiante,
            'revisor' => $coordinador,
            'grupo' => null,
            'folio' => 'IPSS-COMP-2026-T1-00001',
            'fechaEmision' => '17/12/2026',
        ])->render();

        $this->assertStringContainsString('data:image/png;base64,', $htmlComprobante);
        $this->assertStringContainsString('header-banner', $htmlComprobante);
    }
}
