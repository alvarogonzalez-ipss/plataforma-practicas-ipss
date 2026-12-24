<?php

namespace Tests\Unit;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use App\Policies\DocumentoSolicitudPolicy;
use App\Policies\SolicitudPolicy;
use App\Policies\UserPolicy;
use Tests\TestCase;

class PoliticasAutorizacionUnitTest extends TestCase
{
    public function test_solicitud_policy_controla_acceso_por_rol_propiedad_y_estado(): void
    {
        $policy = new SolicitudPolicy;

        $estudiante = $this->crearUsuario(1, User::ROL_ESTUDIANTE);
        $otroEstudiante = $this->crearUsuario(2, User::ROL_ESTUDIANTE);
        $estudianteInactivo = $this->crearUsuario(3, User::ROL_ESTUDIANTE, false);
        $supervisorAsignado = $this->crearUsuario(4, User::ROL_SUPERVISOR);
        $otroSupervisor = $this->crearUsuario(5, User::ROL_SUPERVISOR);
        $coordinador = $this->crearUsuario(6, User::ROL_COORDINADOR);
        $admin = $this->crearUsuario(7, User::ROL_ADMIN);

        $solicitudObservada = $this->crearSolicitud(1, Solicitud::ESTADO_CON_OBSERVACIONES, 4);
        $solicitudAprobada = $this->crearSolicitud(1, Solicitud::ESTADO_APROBADA, 4);
        $solicitudRechazada = $this->crearSolicitud(1, Solicitud::ESTADO_RECHAZADA, 4);

        $this->assertTrue($policy->viewAny($estudiante));
        $this->assertFalse($policy->viewAny($estudianteInactivo));

        $this->assertTrue($policy->view($estudiante, $solicitudObservada));
        $this->assertFalse($policy->view($otroEstudiante, $solicitudObservada));
        $this->assertTrue($policy->view($supervisorAsignado, $solicitudObservada));
        $this->assertFalse($policy->view($otroSupervisor, $solicitudObservada));
        $this->assertTrue($policy->view($coordinador, $solicitudObservada));
        $this->assertTrue($policy->view($admin, $solicitudObservada));

        $this->assertTrue($policy->create($estudiante));
        $this->assertFalse($policy->create($estudianteInactivo));
        $this->assertFalse($policy->create($coordinador));

        $this->assertTrue($policy->subsanar($estudiante, $solicitudObservada));
        $this->assertFalse($policy->subsanar($estudiante, $solicitudAprobada));
        $this->assertFalse($policy->subsanar($otroEstudiante, $solicitudObservada));

        $this->assertTrue($policy->revisar($coordinador, $solicitudObservada));
        $this->assertTrue($policy->revisar($admin, $solicitudObservada));
        $this->assertFalse($policy->revisar($estudiante, $solicitudObservada));
        $this->assertFalse($policy->revisar($supervisorAsignado, $solicitudObservada));

        $this->assertTrue($policy->anular($estudiante, $solicitudObservada));
        $this->assertFalse($policy->anular($estudiante, $solicitudAprobada));
        $this->assertTrue($policy->anular($coordinador, $solicitudAprobada));
        $this->assertFalse($policy->anular($admin, $solicitudRechazada));
    }

    public function test_documento_solicitud_policy_protege_descarga_y_carga_privada(): void
    {
        $policy = new DocumentoSolicitudPolicy;

        $estudiante = $this->crearUsuario(10, User::ROL_ESTUDIANTE);
        $otroEstudiante = $this->crearUsuario(11, User::ROL_ESTUDIANTE);
        $inactivo = $this->crearUsuario(12, User::ROL_ESTUDIANTE, false);
        $supervisorAsignado = $this->crearUsuario(13, User::ROL_SUPERVISOR);
        $otroSupervisor = $this->crearUsuario(14, User::ROL_SUPERVISOR);
        $coordinador = $this->crearUsuario(15, User::ROL_COORDINADOR);

        $solicitudEnviada = $this->crearSolicitud(10, Solicitud::ESTADO_ENVIADA, 13);
        $solicitudAprobada = $this->crearSolicitud(10, Solicitud::ESTADO_APROBADA, 13);

        $documento = new DocumentoSolicitud;
        $documento->setRelation('solicitud', $solicitudEnviada);

        $documentoHuerfano = new DocumentoSolicitud;
        $documentoHuerfano->setRelation('solicitud', null);

        $this->assertFalse($policy->view($inactivo, $documento));
        $this->assertFalse($policy->view($coordinador, $documentoHuerfano));
        $this->assertTrue($policy->view($estudiante, $documento));
        $this->assertFalse($policy->view($otroEstudiante, $documento));
        $this->assertTrue($policy->view($supervisorAsignado, $documento));
        $this->assertFalse($policy->view($otroSupervisor, $documento));
        $this->assertTrue($policy->view($coordinador, $documento));

        $this->assertTrue($policy->create($estudiante, $solicitudEnviada));
        $this->assertFalse($policy->create($estudiante, $solicitudAprobada));
        $this->assertFalse($policy->create($otroEstudiante, $solicitudEnviada));
        $this->assertTrue($policy->create($coordinador, $solicitudAprobada));
    }

    public function test_user_policy_restringe_gestion_a_admin_y_evita_autodesactivacion(): void
    {
        $policy = new UserPolicy;

        $admin = $this->crearUsuario(100, User::ROL_ADMIN);
        $adminInactivo = $this->crearUsuario(101, User::ROL_ADMIN, false);
        $coordinador = $this->crearUsuario(102, User::ROL_COORDINADOR);
        $estudiante = $this->crearUsuario(103, User::ROL_ESTUDIANTE);

        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue($policy->create($admin));
        $this->assertTrue($policy->update($admin, $estudiante));
        $this->assertTrue($policy->toggleActive($admin, $estudiante));
        $this->assertFalse($policy->toggleActive($admin, $admin));

        $this->assertFalse($policy->viewAny($adminInactivo));
        $this->assertFalse($policy->viewAny($coordinador));
        $this->assertFalse($policy->create($coordinador));
        $this->assertFalse($policy->update($coordinador, $estudiante));
        $this->assertFalse($policy->toggleActive($coordinador, $estudiante));
    }

    private function crearUsuario(int $id, string $rol, bool $activo = true): User
    {
        $user = new User([
            'rol' => $rol,
            'activo' => $activo,
        ]);
        $user->id = $id;

        return $user;
    }

    private function crearSolicitud(int $estudianteId, string $estado, ?int $supervisorId = null): Solicitud
    {
        return new Solicitud([
            'estudiante_id' => $estudianteId,
            'estado' => $estado,
            'supervisor_id' => $supervisorId,
        ]);
    }
}
