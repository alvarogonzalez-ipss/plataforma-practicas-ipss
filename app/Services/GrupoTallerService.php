<?php

namespace App\Services;

use App\Models\GrupoTaller;
use App\Models\GrupoTallerUser;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GrupoTallerService
{
    /**
     * Crea un nuevo grupo de Taller de Integración para un estudiante en Clínica Tecnológica.
     */
    public function crearGrupo(Solicitud $solicitudCreadora, string $nombreGrupo): GrupoTaller
    {
        $nombreLimpio = trim($nombreGrupo);
        if ($nombreLimpio === '' || mb_strlen($nombreLimpio) > 100) {
            throw new InvalidArgumentException(
                'El nombre del grupo es obligatorio y no puede superar los 100 caracteres.'
            );
        }

        $this->validarSolicitudAptaParaGrupo($solicitudCreadora);

        return DB::transaction(function () use ($solicitudCreadora, $nombreLimpio): GrupoTaller {
            if ($solicitudCreadora->membresiaGrupoTaller()->exists()) {
                throw new InvalidArgumentException('Esta solicitud ya se encuentra vinculada a un grupo de taller.');
            }

            $grupo = GrupoTaller::create([
                'nombre_grupo' => $nombreLimpio,
                'anio' => $solicitudCreadora->anio,
                'trimestre' => $solicitudCreadora->trimestre,
                'min_integrantes' => GrupoTaller::MIN_INTEGRANTES,
                'max_integrantes' => GrupoTaller::MAX_INTEGRANTES,
                'estado_grupo' => GrupoTaller::ESTADO_EN_FORMACION,
            ]);

            GrupoTallerUser::create([
                'grupo_taller_id' => $grupo->id,
                'estudiante_id' => $solicitudCreadora->estudiante_id,
                'solicitud_id' => $solicitudCreadora->id,
            ]);

            return $grupo->fresh(['estudiantes', 'solicitudes']);
        });
    }

    /**
     * Incorpora a un estudiante con solicitud en Clínica Tecnológica a un grupo existente,
     * controlando concurrencia y el límite estricto de 2 a 3 integrantes.
     */
    public function unirseAGrupo(GrupoTaller $grupo, Solicitud $solicitud): GrupoTaller
    {
        $this->validarSolicitudAptaParaGrupo($solicitud);

        return DB::transaction(function () use ($grupo, $solicitud): GrupoTaller {
            $grupoBloqueado = GrupoTaller::whereKey($grupo->id)->lockForUpdate()->firstOrFail();

            if ($grupoBloqueado->anio !== $solicitud->anio || $grupoBloqueado->trimestre !== $solicitud->trimestre) {
                throw new InvalidArgumentException(
                    'El grupo seleccionado pertenece a un año o trimestre distinto al de la solicitud.'
                );
            }

            if ($grupoBloqueado->estado_grupo === GrupoTaller::ESTADO_VALIDADO) {
                throw new InvalidArgumentException('No es posible unirse a un grupo que ya fue validado.');
            }

            if ($solicitud->membresiaGrupoTaller()->exists()) {
                throw new InvalidArgumentException('El estudiante ya pertenece a un grupo de taller para esta solicitud.');
            }

            if (! $grupoBloqueado->tieneCupoDisponible()) {
                throw new InvalidArgumentException(
                    'El grupo ya alcanzó el máximo permitido de 3 integrantes.'
                );
            }

            GrupoTallerUser::create([
                'grupo_taller_id' => $grupoBloqueado->id,
                'estudiante_id' => $solicitud->estudiante_id,
                'solicitud_id' => $solicitud->id,
            ]);

            $this->sincronizarEstadoFormacion($grupoBloqueado);

            return $grupoBloqueado->fresh(['estudiantes', 'solicitudes']);
        });
    }

    /**
     * Retira una solicitud del grupo mientras el grupo no esté validado.
     * Si el grupo queda sin integrantes, se elimina automáticamente.
     */
    public function salirDeGrupo(GrupoTaller $grupo, Solicitud $solicitud): ?GrupoTaller
    {
        return DB::transaction(function () use ($grupo, $solicitud): ?GrupoTaller {
            $grupoBloqueado = GrupoTaller::whereKey($grupo->id)->lockForUpdate()->firstOrFail();

            if ($grupoBloqueado->estado_grupo === GrupoTaller::ESTADO_VALIDADO) {
                throw new InvalidArgumentException('No es posible abandonar un grupo ya validado por coordinación.');
            }

            $eliminados = GrupoTallerUser::where('grupo_taller_id', $grupoBloqueado->id)
                ->where('solicitud_id', $solicitud->id)
                ->delete();

            if ($eliminados === 0) {
                throw new InvalidArgumentException('La solicitud indicada no pertenece a este grupo.');
            }

            if ($grupoBloqueado->cantidadIntegrantes() === 0) {
                $grupoBloqueado->delete();

                return null;
            }

            $this->sincronizarEstadoFormacion($grupoBloqueado);

            return $grupoBloqueado->fresh(['estudiantes', 'solicitudes']);
        });
    }

    /**
     * Valida formalmente el grupo desde Coordinación verificando el rango de 2 a 3 integrantes.
     */
    public function validarGrupo(GrupoTaller $grupo, User $actor): GrupoTaller
    {
        if (! $actor->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
            throw new InvalidArgumentException('Solo coordinación o administración puede validar grupos de taller.');
        }

        return DB::transaction(function () use ($grupo): GrupoTaller {
            $grupoBloqueado = GrupoTaller::whereKey($grupo->id)->lockForUpdate()->firstOrFail();

            if (! $grupoBloqueado->cumpleRangoIntegrantes()) {
                throw new InvalidArgumentException(
                    'El grupo debe contar con un mínimo de 2 y un máximo de 3 integrantes para ser validado.'
                );
            }

            $haySolicitudesInvalidas = $grupoBloqueado->solicitudes()
                ->where(function ($query): void {
                    $query->where('modalidad', '!=', Solicitud::MODALIDAD_CLINICA)
                        ->orWhereIn('estado', [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA]);
                })
                ->exists();

            if ($haySolicitudesInvalidas) {
                throw new InvalidArgumentException(
                    'Todas las solicitudes del grupo deben corresponder a Clínica Tecnológica activa.'
                );
            }

            $grupoBloqueado->estado_grupo = GrupoTaller::ESTADO_VALIDADO;
            $grupoBloqueado->save();

            return $grupoBloqueado->fresh(['estudiantes', 'solicitudes']);
        });
    }

    private function validarSolicitudAptaParaGrupo(Solicitud $solicitud): void
    {
        if (! $solicitud->permiteGrupoTaller()) {
            throw new InvalidArgumentException(
                'Solo las solicitudes en modalidad Clínica Tecnológica pueden participar en grupos de Taller.'
            );
        }

        if (in_array($solicitud->estado, [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA], true)) {
            throw new InvalidArgumentException(
                'Una solicitud rechazada o anulada no puede integrarse a un grupo de Taller.'
            );
        }
    }

    private function sincronizarEstadoFormacion(GrupoTaller $grupo): void
    {
        $max = $grupo->max_integrantes ?? GrupoTaller::MAX_INTEGRANTES;
        $grupo->estado_grupo = $grupo->cantidadIntegrantes() >= $max
            ? GrupoTaller::ESTADO_COMPLETO
            : GrupoTaller::ESTADO_EN_FORMACION;
        $grupo->save();
    }
}
