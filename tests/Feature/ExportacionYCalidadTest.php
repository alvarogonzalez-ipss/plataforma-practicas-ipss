<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use App\Rules\RutChileno;
use App\Services\GrupoTallerService;
use App\Services\SolicitudService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportacionYCalidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinador_exporta_nomina_solicitudes_csv_filtrada_y_sanitizada_y_estudiante_es_bloqueado(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);

        $solicitudService = app(SolicitudService::class);
        $coordinador = User::factory()->coordinador()->create();
        $est1 = User::factory()->estudiante(User::NIVEL_TECNICO)->create(['name' => 'Ana Valdés']);
        $est2 = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create(['name' => 'Luis Tapia']);

        // Solicitud T1 con fórmula peligrosa en empresa_nombre para validar sanitización CSV
        $solicitudService->crearSolicitud($est1, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'empresa_nombre' => '=SUM(A1:A2) Empresa Peligrosa',
            'empresa_rut' => RutChileno::formatear(76111222),
            'supervisor_empresa_nombre' => 'Carlos Jefe',
            'supervisor_empresa_email' => 'cjefe@empresa.cl',
        ], [
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => UploadedFile::fake()->createWithContent('ficha.pdf', "%PDF-1.4\n%%EOF"),
        ]);

        // Solicitud T3 que no debe aparecer al filtrar por T1
        $solicitudService->crearSolicitud($est2, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        // Estudiante no puede exportar nóminas
        $this->actingAs($est1)
            ->get(route('coordinador.solicitudes.exportar'))
            ->assertForbidden();

        // Coordinador exporta filtrando por T1
        $response = $this->actingAs($coordinador)
            ->get(route('coordinador.solicitudes.exportar', ['trimestre' => Solicitud::TRIMESTRE_T1]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $contenido = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('Ana Valdés', $contenido);
        $this->assertStringContainsString("'=SUM(A1:A2) Empresa Peligrosa", $contenido);
        $this->assertStringNotContainsString('Luis Tapia', $contenido);
    }

    public function test_coordinador_exporta_grupos_taller_csv_con_integrantes(): void
    {
        $solicitudService = app(SolicitudService::class);
        $grupoService = app(GrupoTallerService::class);

        $coordinador = User::factory()->coordinador()->create();
        $est1 = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create(['name' => 'Sofía Araya']);
        $est2 = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create(['name' => 'Tomás Díaz']);

        $sol1 = $solicitudService->crearSolicitud($est1, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);
        $sol2 = $solicitudService->crearSolicitud($est2, [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        $grupo = $grupoService->crearGrupo($sol1, 'Equipo Exportación IPSS');
        $grupoService->unirseAGrupo($grupo, $sol2);

        $this->actingAs($est1)
            ->get(route('coordinador.grupos.exportar'))
            ->assertForbidden();

        $response = $this->actingAs($coordinador)
            ->get(route('coordinador.grupos.exportar', ['trimestre' => Solicitud::TRIMESTRE_T3]));

        $response->assertOk();
        $contenido = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('Equipo Exportación IPSS', $contenido);
        $this->assertStringContainsString('Sofía Araya', $contenido);
        $this->assertStringContainsString('Tomás Díaz', $contenido);
    }

    public function test_regla_rut_chileno_y_mensajes_de_validacion_en_espanol(): void
    {
        // Validación unitaria de Módulo 11 (con puntos, sin puntos y DV K/k)
        $this->assertTrue(RutChileno::esValido('76.111.222-8'));
        $this->assertTrue(RutChileno::esValido('76111222-8'));
        $this->assertTrue(RutChileno::esValido(RutChileno::formatear(20111222)));
        $this->assertFalse(RutChileno::esValido('76.111.222-3'));
        $this->assertFalse(RutChileno::esValido('12345-6'));
        $this->assertFalse(RutChileno::esValido('no-es-rut'));

        // Forzar locale español y validar respuestas HTTP en español
        app()->setLocale('es');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.usuarios.store'), [
                'rut' => '16.999.888-7', // DV incorrecto (debería ser 4)
                'name' => '',
                'email' => 'correo-invalido',
                'rol' => User::ROL_SUPERVISOR,
            ])
            ->assertSessionHasErrors([
                'rut' => 'El RUT debe ser un RUT chileno válido (ej. 12.345.678-5).',
                'name' => 'El campo nombre completo es obligatorio.',
                'email' => 'El campo correo institucional debe ser una dirección de correo electrónico válida.',
            ]);

        $estudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create();
        $this->actingAs($estudiante)
            ->post(route('estudiante.solicitudes.store'), [
                'anio' => 2026,
                'trimestre' => Solicitud::TRIMESTRE_T1,
                'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
                'empresa_nombre' => 'Empresa Prueba',
                'empresa_rut' => '76.111.222-3', // DV inválido
                'supervisor_empresa_nombre' => 'Pedro Pérez',
                'supervisor_empresa_email' => 'pedro@prueba.cl',
                DocumentoSolicitud::TIPO_FICHA_FIRMADA => UploadedFile::fake()->createWithContent('f.pdf', "%PDF-1.4\n%%EOF"),
            ])
            ->assertSessionHasErrors([
                'empresa_rut' => 'El RUT de la empresa debe ser un RUT chileno válido (ej. 12.345.678-5).',
            ]);
    }
}
