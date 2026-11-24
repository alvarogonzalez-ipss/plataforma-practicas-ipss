<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\DocumentoPrivadoService;
use App\Services\GrupoTallerService;
use App\Services\SeguroEscolarService;
use App\Services\SolicitudService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ServiciosNegocioTest extends TestCase
{
    use RefreshDatabase;

    private SolicitudService $solicitudService;

    private GrupoTallerService $grupoTallerService;

    private DocumentoPrivadoService $documentoPrivadoService;

    private SeguroEscolarService $seguroEscolarService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->solicitudService = app(SolicitudService::class);
        $this->grupoTallerService = app(GrupoTallerService::class);
        $this->documentoPrivadoService = app(DocumentoPrivadoService::class);
        $this->seguroEscolarService = app(SeguroEscolarService::class);
    }

    public function test_flujo_completo_convencional_subsanacion_y_emision_real_de_seguro_escolar(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');

        $estudiante = User::factory()->create([
            'rut' => '20.111.222-3',
            'rol' => User::ROL_ESTUDIANTE,
            'carrera' => 'Técnico en Programación y Análisis de Sistemas',
            'nivel_formativo' => User::NIVEL_TECNICO,
        ]);
        $coordinador = User::factory()->create(['rol' => User::ROL_COORDINADOR]);
        $supervisor = User::factory()->create(['rol' => User::ROL_SUPERVISOR]);

        $fichaV1 = UploadedFile::fake()->createWithContent('ficha_v1.pdf', "%PDF-1.4\n%Ficha v1\n%%EOF");

        // 1. Estudiante crea solicitud convencional
        $solicitud = $this->solicitudService->crearSolicitud($estudiante, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'empresa_nombre' => 'Tecnología Austral SpA',
            'empresa_rut' => '76.111.222-3',
            'supervisor_empresa_nombre' => 'Carlos Méndez',
            'supervisor_empresa_email' => 'cmendez@austral.cl',
            'supervisor_empresa_telefono' => '+56988887777',
            'funciones_declaradas' => 'Soporte técnico y mantención de aplicaciones web.',
        ], [
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => $fichaV1,
        ]);

        $this->assertSame(Solicitud::ESTADO_ENVIADA, $solicitud->estado);
        $this->assertSame(Solicitud::TALLER_INDIVIDUAL, $solicitud->modalidad_taller);
        $this->assertSame(360, $solicitud->horas_requeridas);
        $this->assertFalse($solicitud->seguro_escolar_emitido);

        // 2. Coordinador pasa a revisión y luego observa con motivo obligatorio
        $solicitud = $this->solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solicitud = $this->solicitudService->transicionarEstado(
            $solicitud,
            $coordinador,
            Solicitud::ESTADO_CON_OBSERVACIONES,
            'Falta firma del supervisor en la página 2 de la ficha.'
        );
        $this->assertSame(Solicitud::ESTADO_CON_OBSERVACIONES, $solicitud->estado);
        $this->assertSame('Falta firma del supervisor en la página 2 de la ficha.', $solicitud->observacion_actual);

        // 3. Estudiante subsana adjuntando ficha v2 -> versión se incrementa automáticamente
        $fichaV2 = UploadedFile::fake()->createWithContent('ficha_firmada_v2.pdf', "%PDF-1.4\n%Ficha v2 firmada\n%%EOF");
        $solicitud = $this->solicitudService->subsanarObservaciones($solicitud, $estudiante, [], [
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => $fichaV2,
        ]);

        $this->assertSame(Solicitud::ESTADO_ENVIADA, $solicitud->estado);
        $this->assertNull($solicitud->observacion_actual);

        $versionesFicha = $solicitud->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_FICHA_FIRMADA)
            ->orderBy('version')
            ->pluck('version')
            ->all();
        $this->assertSame([1, 2], $versionesFicha);

        // 4. Coordinador revisa y aprueba -> debe emitir PDF real de Seguro Escolar en disco privado
        $solicitud = $this->solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solicitud = $this->solicitudService->transicionarEstado(
            $solicitud,
            $coordinador,
            Solicitud::ESTADO_APROBADA,
            'Solicitud aprobada conforme.',
            $supervisor
        );

        $this->assertSame(Solicitud::ESTADO_APROBADA, $solicitud->estado);
        $this->assertSame($supervisor->id, $solicitud->supervisor_id);
        $this->assertTrue($solicitud->seguro_escolar_emitido);
        $this->assertFalse($solicitud->recordatorio_eva_enviado);

        $cartaSeguro = $solicitud->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR)
            ->firstOrFail();

        $this->assertTrue($cartaSeguro->existeEnDiscoPrivado());
        $contenidoPdf = $this->documentoPrivadoService->obtenerContenido($cartaSeguro);
        $this->assertStringStartsWith('%PDF-', $contenidoPdf);

        $stream = $this->documentoPrivadoService->descargar($cartaSeguro);
        $this->assertInstanceOf(StreamedResponse::class, $stream);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_convalidacion_valida_minimo_12_meses_y_activa_eva_sin_seguro_escolar(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);

        $estudiante = User::factory()->create([
            'rol' => User::ROL_ESTUDIANTE,
            'carrera' => 'Ingeniería en Informática',
            'nivel_formativo' => User::NIVEL_INGENIERIA,
        ]);
        $coordinador = User::factory()->create(['rol' => User::ROL_COORDINADOR]);

        $pdfAntiguedad = UploadedFile::fake()->createWithContent('antiguedad.pdf', "%PDF-1.4\n%Antiguedad\n%%EOF");
        $pdfRtm = UploadedFile::fake()->createWithContent('rtm_inicial.pdf', "%PDF-1.4\n%RTM\n%%EOF");

        // Rechaza < 12 meses
        try {
            $this->solicitudService->crearSolicitud($estudiante, [
                'anio' => 2026,
                'trimestre' => Solicitud::TRIMESTRE_T3,
                'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
                'empresa_nombre' => 'Empresa Demo S.A.',
                'meses_experiencia_declarados' => 11,
            ], [
                DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD => $pdfAntiguedad,
                DocumentoSolicitud::TIPO_RTM_INICIAL => $pdfRtm,
            ]);
            $this->fail('Debió rechazar una convalidación con menos de 12 meses.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('12 meses', $e->getMessage());
        }

        // Crea con 14 meses y aprueba
        $solicitud = $this->solicitudService->crearSolicitud($estudiante, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
            'empresa_nombre' => 'Empresa Demo S.A.',
            'meses_experiencia_declarados' => 14,
        ], [
            DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD => $pdfAntiguedad,
            DocumentoSolicitud::TIPO_RTM_INICIAL => $pdfRtm,
        ]);

        $solicitud = $this->solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_EN_REVISION);
        $solicitud = $this->solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_APROBADA);

        $this->assertSame(Solicitud::TALLER_INDIVIDUAL, $solicitud->modalidad_taller);
        $this->assertFalse($solicitud->seguro_escolar_emitido);
        $this->assertTrue($solicitud->recordatorio_eva_enviado);
        $this->assertFalse(
            $solicitud->documentos()->where('tipo_documento', DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR)->exists()
        );

        // Emisión directa de Seguro Escolar sobre convalidación debe fallar
        $this->expectException(InvalidArgumentException::class);
        $this->seguroEscolarService->emitirParaSolicitud($solicitud, $coordinador);
    }

    public function test_clinica_tecnologica_omite_empresa_y_gestiona_grupos_de_2_a_3_integrantes(): void
    {
        $coordinador = User::factory()->create(['rol' => User::ROL_COORDINADOR]);
        $estudiantes = User::factory()->count(4)->create([
            'rol' => User::ROL_ESTUDIANTE,
            'carrera' => 'Ingeniería en Informática',
            'nivel_formativo' => User::NIVEL_INGENIERIA,
        ]);

        $solicitudes = $estudiantes->map(fn (User $est) => $this->solicitudService->crearSolicitud($est, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
            'empresa_nombre' => 'Empresa Ignorada SpA', // Debe limpiarse automáticamente
            'empresa_rut' => '76.000.000-0',
            'funciones_declaradas' => 'Célula de desarrollo de software IPSS.',
        ]));

        $this->assertNull($solicitudes[0]->empresa_nombre);
        $this->assertNull($solicitudes[0]->empresa_rut);
        $this->assertSame(Solicitud::TALLER_GRUPAL, $solicitudes[0]->modalidad_taller);

        // Crear grupo con integrante 1 -> estado en_formacion
        $grupo = $this->grupoTallerService->crearGrupo($solicitudes[0], 'Célula Innovación T3');
        $this->assertSame(GrupoTaller::ESTADO_EN_FORMACION, $grupo->estado_grupo);
        $this->assertSame(1, $grupo->cantidadIntegrantes());

        // No puede validarse con solo 1 integrante
        try {
            $this->grupoTallerService->validarGrupo($grupo, $coordinador);
            $this->fail('No debe validar un grupo con menos de 2 integrantes.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('mínimo de 2', $e->getMessage());
        }

        // Integrante 2 se une -> en_formacion (aún queda 1 cupo hasta 3)
        $grupo = $this->grupoTallerService->unirseAGrupo($grupo, $solicitudes[1]);
        $this->assertSame(2, $grupo->cantidadIntegrantes());
        $this->assertSame(GrupoTaller::ESTADO_EN_FORMACION, $grupo->estado_grupo);

        // Integrante 3 se une -> pasa automáticamente a completo
        $grupo = $this->grupoTallerService->unirseAGrupo($grupo, $solicitudes[2]);
        $this->assertSame(3, $grupo->cantidadIntegrantes());
        $this->assertSame(GrupoTaller::ESTADO_COMPLETO, $grupo->estado_grupo);

        // Integrante 4 no puede unirse (máx 3)
        try {
            $this->grupoTallerService->unirseAGrupo($grupo, $solicitudes[3]);
            $this->fail('No debe permitir un 4to integrante.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('máximo permitido de 3', $e->getMessage());
        }

        // Si integrante 3 rechaza/anula su solicitud antes de validar grupo, se desvincula y grupo vuelve a en_formacion
        $this->solicitudService->transicionarEstado($solicitudes[2], $estudiantes[2], Solicitud::ESTADO_ANULADA);
        $grupo->refresh();
        $this->assertSame(2, $grupo->cantidadIntegrantes());
        $this->assertSame(GrupoTaller::ESTADO_EN_FORMACION, $grupo->estado_grupo);

        // Coordinador valida grupo con 2 integrantes
        $grupo = $this->grupoTallerService->validarGrupo($grupo, $coordinador);
        $this->assertSame(GrupoTaller::ESTADO_VALIDADO, $grupo->estado_grupo);
    }

    public function test_maquina_de_estados_y_seguridad_documental_bloquean_operaciones_invalidas(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);

        $estudiante = User::factory()->create(['rol' => User::ROL_ESTUDIANTE]);
        $coordinador = User::factory()->create(['rol' => User::ROL_COORDINADOR]);

        // Bloquea archivo que no es PDF
        $archivoTxt = UploadedFile::fake()->createWithContent('malicioso.txt', 'hola mundo');
        try {
            $this->solicitudService->crearSolicitud($estudiante, [
                'anio' => 2026,
                'trimestre' => Solicitud::TRIMESTRE_T1,
                'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
                'empresa_nombre' => 'Empresa Válida',
                'empresa_rut' => '76.222.333-4',
                'supervisor_empresa_nombre' => 'Luis',
                'supervisor_empresa_email' => 'luis@empresa.cl',
            ], [
                DocumentoSolicitud::TIPO_FICHA_FIRMADA => $archivoTxt,
            ]);
            $this->fail('Debió rechazar archivos no PDF.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PDF', $e->getMessage());
        }

        // Crea solicitud en Clínica para probar máquina de estados
        $solicitud = $this->solicitudService->crearSolicitud($estudiante, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        // No permite saltar de enviada directo a aprobada
        try {
            $this->solicitudService->transicionarEstado($solicitud, $coordinador, Solicitud::ESTADO_APROBADA);
            $this->fail('No debe permitir aprobar sin pasar por en_revision.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Transición no permitida', $e->getMessage());
        }

        // Estudiante no puede mover su solicitud a en_revision
        $this->expectException(InvalidArgumentException::class);
        $this->solicitudService->transicionarEstado($solicitud, $estudiante, Solicitud::ESTADO_EN_REVISION);
    }
}
