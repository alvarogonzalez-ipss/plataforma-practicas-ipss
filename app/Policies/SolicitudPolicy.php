<?php

namespace App\Policies;

use App\Models\Solicitud;
use App\Models\User;

class SolicitudPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo;
    }

    public function view(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo) {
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

    public function create(User $user): bool
    {
        return $user->activo && $user->esEstudiante();
    }

    public function subsanar(User $user, Solicitud $solicitud): bool
    {
        return $user->activo
            && $user->esEstudiante()
            && $solicitud->estudiante_id === $user->id
            && $solicitud->estado === Solicitud::ESTADO_CON_OBSERVACIONES;
    }

    public function revisar(User $user, Solicitud $solicitud): bool
    {
        return $user->activo && $user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN);
    }

    public function anular(User $user, Solicitud $solicitud): bool
    {
        if (! $user->activo) {
            return false;
        }

        if (in_array($solicitud->estado, [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA], true)) {
            return false;
        }

        if ($user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
            return true;
        }

        return $solicitud->estudiante_id === $user->id
            && $solicitud->estado !== Solicitud::ESTADO_APROBADA;
    }
}
