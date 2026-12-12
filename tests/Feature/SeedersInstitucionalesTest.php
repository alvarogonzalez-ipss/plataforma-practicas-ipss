<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\HistorialEstado;
use App\Models\Solicitud;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeedersInstitucionalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_institucionales_poblan_roles_y_son_idempotentes(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');

        // Primera ejecución completa
        $this->seed(DatabaseSeeder::class);
        $conteoUsuariosInicial = User::count();
        $conteoSolicitudesInicial = Solicitud::count();
        $conteoDocumentosInicial = DocumentoSolicitud::count();
        $conteoHistorialInicial = HistorialEstado::count();

        // Segunda ejecución para validar idempotencia (sin duplicar registros ni violar UNIQUE)
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($conteoUsuariosInicial, User::count());
        $this->assertSame($conteoSolicitudesInicial, Solicitud::count());
        $this->assertSame($conteoDocumentosInicial, DocumentoSolicitud::count());
        $this->assertSame($conteoHistorialInicial, HistorialEstado::count());

        // Verificar los 4 roles institucionales y dominio @ipss.cl
        foreach (User::ROLES as $rol) {
            $this->assertTrue(User::where('rol', $rol)->exists(), "Debe existir al menos un usuario con rol {$rol}");
        }

        User::all()->each(function (User $user): void {
            $this->assertStringEndsWith('@ipss.cl', $user->email);
            $this->assertTrue($user->activo);
        });
    }

    public function test_seeders_cumplen_reglas_criticas_de_las_tres_modalidades(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        // 1. Convencional: empresa, supervisor, 360 hrs, ficha firmada, taller individual y Seguro Escolar al aprobarse
        $convencionales = Solicitud::porModalidad(Solicitud::MODALIDAD_CONVENCIONAL)->get();
        $this->assertNotEmpty($convencionales);

        foreach ($convencionales as $sol) {
            $this->assertNotNull($sol->empresa_nombre);
            $this->assertNotNull($sol->supervisor_empresa_nombre);
            $this->assertSame(Solicitud::HORAS_CONVENCIONAL, $sol->horas_requeridas);
            $this->assertSame(Solicitud::TALLER_INDIVIDUAL, $sol->modalidad_taller);
            $this->assertTrue(
                $sol->documentos()->where('tipo_documento', DocumentoSolicitud::TIPO_FICHA_FIRMADA)->exists()
            );

            if ($sol->estado === Solicitud::ESTADO_APROBADA) {
                $this->assertTrue($sol->seguro_escolar_emitido);
                $this->assertTrue(
                    $sol->documentos()->where('tipo_documento', DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR)->exists()
                );
            }
        }

        // 2. Convalidación: mín 12 meses en aprobadas, RTM inicial, SIN seguro escolar, recordatorio EVA y taller individual
        $convalidacionAprobada = Solicitud::porModalidad(Solicitud::MODALIDAD_CONVALIDACION)
            ->porEstado(Solicitud::ESTADO_APROBADA)
            ->firstOrFail();

        $this->assertGreaterThanOrEqual(Solicitud::MESES_MINIMOS_CONVALIDACION, $convalidacionAprobada->meses_experiencia_declarados);
        $this->assertFalse($convalidacionAprobada->seguro_escolar_emitido);
        $this->assertTrue($convalidacionAprobada->recordatorio_eva_enviado);
        $this->assertSame(Solicitud::TALLER_INDIVIDUAL, $convalidacionAprobada->modalidad_taller);
        $this->assertTrue(
            $convalidacionAprobada->documentos()->where('tipo_documento', DocumentoSolicitud::TIPO_RTM_INICIAL)->exists()
        );
        $comprobanteConvalidacion = $convalidacionAprobada->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION)
            ->first();
        $this->assertNotNull($comprobanteConvalidacion);
        $this->assertGreaterThan(10, $comprobanteConvalidacion->peso_kb);

        // 3. Clínica Tecnológica: sin empresa externa, taller grupal y grupos estrictamente entre 2 y 3 integrantes
        $clinicas = Solicitud::porModalidad(Solicitud::MODALIDAD_CLINICA)->get();
        $this->assertNotEmpty($clinicas);

        foreach ($clinicas as $sol) {
            $this->assertNull($sol->empresa_nombre);
            $this->assertNull($sol->empresa_rut);
            $this->assertSame(Solicitud::TALLER_GRUPAL, $sol->modalidad_taller);
        }

        $grupos = GrupoTaller::all();
        $this->assertCount(2, $grupos);
        foreach ($grupos as $grupo) {
            $this->assertTrue($grupo->cumpleRangoIntegrantes());
        }
    }

    public function test_seeders_respetan_trazabilidad_con_motivo_y_almacenamiento_privado_iso_25010(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        // Toda transición a con_observaciones o rechazada posee motivo_u_observacion
        $historialesCriticos = HistorialEstado::whereIn('estado_nuevo', Solicitud::ESTADOS_CON_MOTIVO_OBLIGATORIO)->get();
        $this->assertGreaterThanOrEqual(2, $historialesCriticos->count());

        foreach ($historialesCriticos as $item) {
            $this->assertNotEmpty(trim((string) $item->motivo_u_observacion));
        }

        // 100% de documentos en disco privado y 0 archivos en disco público
        $documentos = DocumentoSolicitud::all();
        $this->assertNotEmpty($documentos);

        foreach ($documentos as $doc) {
            $this->assertTrue($doc->existeEnDiscoPrivado());
            $this->assertSame(DocumentoSolicitud::MIME_PDF, $doc->mime_type);
            $this->assertLessThanOrEqual(DocumentoSolicitud::MAX_PESO_KB, $doc->peso_kb);
        }

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
