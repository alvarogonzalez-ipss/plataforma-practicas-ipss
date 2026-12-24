<?php

namespace Tests\Unit;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\AutenticacionInstitucionalService;
use App\Services\SolicitudService;
use Tests\TestCase;

class ReglasDominioSolicitudTest extends TestCase
{
    public function test_etiquetas_y_motivo_obligatorio_por_estado(): void
    {
        $this->assertSame('Enviada', Solicitud::etiquetaEstado(Solicitud::ESTADO_ENVIADA));
        $this->assertSame('En revisión', Solicitud::etiquetaEstado(Solicitud::ESTADO_EN_REVISION));
        $this->assertSame('Con observaciones', Solicitud::etiquetaEstado(Solicitud::ESTADO_CON_OBSERVACIONES));
        $this->assertSame('Rechazada', Solicitud::etiquetaEstado(Solicitud::ESTADO_RECHAZADA));
        $this->assertSame('Aprobada', Solicitud::etiquetaEstado(Solicitud::ESTADO_APROBADA));
        $this->assertSame('Anulada', Solicitud::etiquetaEstado(Solicitud::ESTADO_ANULADA));
        $this->assertSame('', Solicitud::etiquetaEstado(null));
        $this->assertSame('', Solicitud::etiquetaEstado(''));
        $this->assertSame('Estado personalizado', Solicitud::etiquetaEstado('estado_personalizado'));

        $this->assertTrue(Solicitud::requiereMotivo(Solicitud::ESTADO_CON_OBSERVACIONES));
        $this->assertTrue(Solicitud::requiereMotivo(Solicitud::ESTADO_RECHAZADA));
        $this->assertFalse(Solicitud::requiereMotivo(Solicitud::ESTADO_ENVIADA));
        $this->assertFalse(Solicitud::requiereMotivo(Solicitud::ESTADO_EN_REVISION));
        $this->assertFalse(Solicitud::requiereMotivo(Solicitud::ESTADO_APROBADA));
        $this->assertFalse(Solicitud::requiereMotivo(Solicitud::ESTADO_ANULADA));
    }

    public function test_helpers_modalidad_y_constantes_normativas_ipss(): void
    {
        $convencional = new Solicitud([
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'modalidad_taller' => Solicitud::TALLER_INDIVIDUAL,
        ]);
        $this->assertTrue($convencional->esConvencional());
        $this->assertFalse($convencional->esConvalidacion());
        $this->assertFalse($convencional->esClinicaTecnologica());
        $this->assertFalse($convencional->permiteGrupoTaller());

        $convalidacion = new Solicitud([
            'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
            'modalidad_taller' => Solicitud::TALLER_INDIVIDUAL,
        ]);
        $this->assertTrue($convalidacion->esConvalidacion());
        $this->assertFalse($convalidacion->permiteGrupoTaller());

        $clinica = new Solicitud([
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
            'modalidad_taller' => Solicitud::TALLER_GRUPAL,
        ]);
        $this->assertTrue($clinica->esClinicaTecnologica());
        $this->assertTrue($clinica->permiteGrupoTaller());

        $this->assertSame(360, Solicitud::HORAS_CONVENCIONAL);
        $this->assertSame(12, Solicitud::MESES_MINIMOS_CONVALIDACION);
        $this->assertSame(2, GrupoTaller::MIN_INTEGRANTES);
        $this->assertSame(3, GrupoTaller::MAX_INTEGRANTES);
        $this->assertSame(10240, DocumentoSolicitud::MAX_PESO_KB);
    }

    public function test_matriz_transiciones_maquina_de_estados_es_consistente(): void
    {
        foreach (Solicitud::ESTADOS as $estado) {
            $this->assertArrayHasKey($estado, SolicitudService::TRANSICIONES_VALIDAS);
        }

        $this->assertSame([], SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_RECHAZADA]);
        $this->assertSame([], SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_ANULADA]);

        $this->assertNotContains(
            Solicitud::ESTADO_APROBADA,
            SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_ENVIADA]
        );
        $this->assertContains(
            Solicitud::ESTADO_EN_REVISION,
            SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_ENVIADA]
        );
        $this->assertContains(
            Solicitud::ESTADO_APROBADA,
            SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_EN_REVISION]
        );
        $this->assertContains(
            Solicitud::ESTADO_ENVIADA,
            SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_CON_OBSERVACIONES]
        );
        $this->assertSame(
            [Solicitud::ESTADO_ANULADA],
            SolicitudService::TRANSICIONES_VALIDAS[Solicitud::ESTADO_APROBADA]
        );
    }

    public function test_roles_de_usuario_validacion_dominio_ipss_y_ruta_panel(): void
    {
        $service = new AutenticacionInstitucionalService;

        $this->assertTrue($service->correoEsInstitucional('camila.munoz@ipss.cl'));
        $this->assertTrue($service->correoEsInstitucional('  ESTUDIANTE@ALUMNOS.IPSS.CL  '));
        $this->assertFalse($service->correoEsInstitucional('externo@gmail.com'));
        $this->assertFalse($service->correoEsInstitucional('falso@ipss.cl.externo.com'));
        $this->assertFalse($service->correoEsInstitucional('correo-sin-arroba'));

        $admin = new User(['rol' => User::ROL_ADMIN]);
        $coordinador = new User(['rol' => User::ROL_COORDINADOR]);
        $supervisor = new User(['rol' => User::ROL_SUPERVISOR]);
        $estudiante = new User(['rol' => User::ROL_ESTUDIANTE]);

        $this->assertTrue($admin->esAdmin());
        $this->assertTrue($coordinador->esCoordinador());
        $this->assertTrue($supervisor->esSupervisor());
        $this->assertTrue($estudiante->esEstudiante());
        $this->assertTrue($coordinador->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN));
        $this->assertFalse($estudiante->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN));

        $this->assertSame('admin.panel', $service->rutaPanelPorRol($admin));
        $this->assertSame('coordinador.panel', $service->rutaPanelPorRol($coordinador));
        $this->assertSame('supervisor.panel', $service->rutaPanelPorRol($supervisor));
        $this->assertSame('estudiante.panel', $service->rutaPanelPorRol($estudiante));
    }
}
