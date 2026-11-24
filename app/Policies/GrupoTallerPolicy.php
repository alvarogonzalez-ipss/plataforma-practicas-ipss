<?php

namespace App\Policies;

use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;

class GrupoTallerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activo;
    }

    public function view(User $user, GrupoTaller $grupo): bool
    {
        if (! $user->activo) {
            return false;
        }

        if ($user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN, User::ROL_SUPERVISOR)) {
            return true;
        }

        return $grupo->estado_grupo === GrupoTaller::ESTADO_EN_FORMACION
            || $grupo->estudiantes()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, ?Solicitud $solicitud = null): bool
    {
        if (! $user->activo || ! $user->esEstudiante()) {
            return false;
        }

        if ($solicitud === null) {
            return true;
        }

        return $solicitud->estudiante_id === $user->id
            && $solicitud->permiteGrupoTaller()
            && ! in_array($solicitud->estado, [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA], true);
    }

    public function join(User $user, GrupoTaller $grupo, Solicitud $solicitud): bool
    {
        return $user->activo
            && $user->esEstudiante()
            && $solicitud->estudiante_id === $user->id
            && $solicitud->permiteGrupoTaller()
            && ! in_array($solicitud->estado, [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA], true)
            && $grupo->anio === $solicitud->anio
            && $grupo->trimestre === $solicitud->trimestre
            && $grupo->estado_grupo !== GrupoTaller::ESTADO_VALIDADO
            && $grupo->tieneCupoDisponible();
    }

    public function leave(User $user, GrupoTaller $grupo, Solicitud $solicitud): bool
    {
        return $user->activo
            && $user->esEstudiante()
            && $solicitud->estudiante_id === $user->id
            && $grupo->estado_grupo !== GrupoTaller::ESTADO_VALIDADO
            && $grupo->membresias()->where('solicitud_id', $solicitud->id)->exists();
    }

    public function validateGroup(User $user, GrupoTaller $grupo): bool
    {
        return $user->activo
            && $user->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)
            && $grupo->cumpleRangoIntegrantes();
    }
}
