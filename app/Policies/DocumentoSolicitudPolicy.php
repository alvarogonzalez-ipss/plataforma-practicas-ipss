<?php

namespace App\Policies;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;

class DocumentoSolicitudPolicy
{
    /**
     * Autoriza la descarga vía stream autenticado desde storage/app/private (ISO 25010).
     */
    public function view(User $user, DocumentoSolicitud $documento): bool
    {
        if (! $user->activo) {
            return false;
        }

        $solicitud = $documento->solicitud;
        if ($solicitud === null) {
            return false;
        }

        if ($user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
            return true;
        }

        if ($user->esSupervisor()) {
            return $solicitud->supervisor_id === $user->id;
        }

        return $solicitud->estudiante_id === $user->id;
    }

    public function create(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
            return true;
        }

        return $user->esEstudiante()
            && $solicitud->estudiante_id === $user->id
            && in_array($solicitud->estado, [Solicitud::ESTADO_ENVIADA, Solicitud::ESTADO_CON_OBSERVACIONES], true);
    }
}
