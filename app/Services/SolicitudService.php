<?php

namespace App\Services;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\HistorialEstado;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\SolicitudEstadoActualizadoNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SolicitudService
{
    /**
     * Mapa estricto de transiciones permitidas en la máquina de estados (RF_09).
     *
     * @var array<string, list<string>>
     */
    public const TRANSICIONES_VALIDAS = [
        Solicitud::ESTADO_ENVIADA => [
            Solicitud::ESTADO_EN_REVISION,
            Solicitud::ESTADO_ANULADA,
        ],
        Solicitud::ESTADO_EN_REVISION => [
            Solicitud::ESTADO_CON_OBSERVACIONES,
            Solicitud::ESTADO_RECHAZADA,
            Solicitud::ESTADO_APROBADA,
            Solicitud::ESTADO_ANULADA,
        ],
        Solicitud::ESTADO_CON_OBSERVACIONES => [
            Solicitud::ESTADO_ENVIADA,
            Solicitud::ESTADO_EN_REVISION,
            Solicitud::ESTADO_ANULADA,
        ],
        Solicitud::ESTADO_APROBADA => [
            Solicitud::ESTADO_ANULADA,
        ],
        Solicitud::ESTADO_RECHAZADA => [],
        Solicitud::ESTADO_ANULADA => [],
    ];

    public function __construct(
        private readonly DocumentoPrivadoService $documentoPrivadoService,
        private readonly SeguroEscolarService $seguroEscolarService,
        private readonly ComprobanteInscripcionService $comprobanteInscripcionService,
        private readonly GrupoTallerService $grupoTallerService
    ) {}

    /**
     * Registra una nueva postulación aplicando las reglas por modalidad, almacenando
     * los PDFs en el disco privado y generando la primera entrada de trazabilidad.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<string, UploadedFile>  $archivos
     */
    public function crearSolicitud(User $estudiante, array $datos, array $archivos = []): Solicitud
    {
        if (! $estudiante->esEstudiante() || ! $estudiante->activo) {
            throw new InvalidArgumentException('Solo estudiantes activos pueden postular a una práctica profesional.');
        }

        $modalidad = (string) ($datos['modalidad'] ?? '');
        if (! in_array($modalidad, Solicitud::MODALIDADES, true)) {
            throw new InvalidArgumentException("La modalidad '{$modalidad}' no es válida.");
        }

        $anio = (int) ($datos['anio'] ?? now()->year);
        $trimestre = (string) ($datos['trimestre'] ?? '');
        if (! in_array($trimestre, Solicitud::TRIMESTRES, true)) {
            throw new InvalidArgumentException("El trimestre '{$trimestre}' no es válido.");
        }

        $datosNormalizados = $this->validarYNormalizarPorModalidad($modalidad, $datos, $archivos, true);

        return DB::transaction(function () use ($estudiante, $anio, $trimestre, $modalidad, $datosNormalizados, $archivos): Solicitud {
            $existeActiva = Solicitud::where('estudiante_id', $estudiante->id)
                ->where('anio', $anio)
                ->where('trimestre', $trimestre)
                ->whereNotIn('estado', [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA])
                ->exists();

            if ($existeActiva) {
                throw new InvalidArgumentException(
                    "Ya existe una solicitud activa para el período {$anio} - {$trimestre}."
                );
            }

            $solicitud = Solicitud::create(array_merge($datosNormalizados, [
                'estudiante_id' => $estudiante->id,
                'anio' => $anio,
                'trimestre' => $trimestre,
                'modalidad' => $modalidad,
                'estado' => Solicitud::ESTADO_ENVIADA,
                'seguro_escolar_emitido' => false,
                'recordatorio_eva_enviado' => false,
                'fecha_envio' => now(),
            ]));

            $this->guardarArchivosAdjuntos($solicitud, $estudiante, $archivos);

            HistorialEstado::create([
                'solicitud_id' => $solicitud->id,
                'usuario_id' => $estudiante->id,
                'estado_anterior' => null,
                'estado_nuevo' => Solicitud::ESTADO_ENVIADA,
                'motivo_u_observacion' => null,
            ]);

            return $solicitud->fresh(['documentos', 'historialEstados']);
        });
    }

    /**
     * Ejecuta una transición controlada en el flujo de estados de la solicitud,
     * disparando automatizaciones institucionales (Seguro Escolar, EVA, desvinculación de grupo).
     */
    public function transicionarEstado(
        Solicitud $solicitud,
        User $actor,
        string $nuevoEstado,
        ?string $motivo = null,
        ?User $supervisorAsignado = null
    ): Solicitud {
        if (! in_array($nuevoEstado, Solicitud::ESTADOS, true)) {
            throw new InvalidArgumentException("El estado '{$nuevoEstado}' no es válido.");
        }

        $motivoLimpio = $motivo !== null ? trim($motivo) : null;
        if (Solicitud::requiereMotivo($nuevoEstado) && blank($motivoLimpio)) {
            throw new InvalidArgumentException(
                "Debe registrar un motivo u observación al cambiar al estado '{$nuevoEstado}'."
            );
        }

        if ($supervisorAsignado !== null && ! $supervisorAsignado->esSupervisor()) {
            throw new InvalidArgumentException('El usuario asignado como supervisor debe tener el rol supervisor.');
        }

        return DB::transaction(function () use ($solicitud, $actor, $nuevoEstado, $motivoLimpio, $supervisorAsignado): Solicitud {
            $solicitudBloqueada = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $estadoAnterior = $solicitudBloqueada->estado;

            $permitidos = self::TRANSICIONES_VALIDAS[$estadoAnterior] ?? [];
            if (! in_array($nuevoEstado, $permitidos, true)) {
                throw new InvalidArgumentException(
                    "Transición no permitida de '{$estadoAnterior}' hacia '{$nuevoEstado}'."
                );
            }

            $this->autorizarActorParaTransicion($solicitudBloqueada, $actor, $estadoAnterior, $nuevoEstado);

            $solicitudBloqueada->estado = $nuevoEstado;

            if ($actor->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
                $solicitudBloqueada->revisado_por = $actor->id;
            }

            if ($supervisorAsignado !== null) {
                $solicitudBloqueada->supervisor_id = $supervisorAsignado->id;
            }

            if (in_array($nuevoEstado, Solicitud::ESTADOS_CON_MOTIVO_OBLIGATORIO, true)) {
                $solicitudBloqueada->observacion_actual = $motivoLimpio;
            } elseif (in_array($nuevoEstado, [Solicitud::ESTADO_APROBADA, Solicitud::ESTADO_ENVIADA], true)) {
                $solicitudBloqueada->observacion_actual = null;
            }

            $solicitudBloqueada->fecha_resolucion = in_array(
                $nuevoEstado,
                [Solicitud::ESTADO_APROBADA, Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA],
                true
            ) ? now() : null;

            if ($nuevoEstado === Solicitud::ESTADO_APROBADA) {
                $this->aplicarReglasAprobacion($solicitudBloqueada, $actor);
            } else {
                $solicitudBloqueada->save();
            }

            if (in_array($nuevoEstado, [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA], true)) {
                $this->desvincularDeGrupoSiCorresponde($solicitudBloqueada);
            }

            HistorialEstado::create([
                'solicitud_id' => $solicitudBloqueada->id,
                'usuario_id' => $actor->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $nuevoEstado,
                'motivo_u_observacion' => $motivoLimpio,
            ]);

            $solicitudActualizada = $solicitudBloqueada->fresh(['documentos', 'historialEstados', 'supervisor', 'revisor', 'estudiante']);

            if ($actor->id !== $solicitudBloqueada->estudiante_id) {
                DB::afterCommit(function () use ($solicitudActualizada, $estadoAnterior, $nuevoEstado, $motivoLimpio): void {
                    $solicitudActualizada->estudiante->notify(
                        new SolicitudEstadoActualizadoNotification(
                            $solicitudActualizada,
                            $estadoAnterior,
                            $nuevoEstado,
                            $motivoLimpio
                        )
                    );
                });
            }

            return $solicitudActualizada;
        });
    }

    /**
     * Permite al estudiante corregir datos/documentos cuando la solicitud está con observaciones
     * y reenviarla a revisión conservando el historial y versionamiento documental.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<string, UploadedFile>  $archivos
     */
    public function subsanarObservaciones(
        Solicitud $solicitud,
        User $estudiante,
        array $datos = [],
        array $archivos = [],
        ?string $comentario = null
    ): Solicitud {
        if ($solicitud->estudiante_id !== $estudiante->id) {
            throw new InvalidArgumentException('Solo el estudiante titular puede subsanar esta solicitud.');
        }

        if ($solicitud->estado !== Solicitud::ESTADO_CON_OBSERVACIONES) {
            throw new InvalidArgumentException(
                'Solo se pueden subsanar solicitudes que se encuentren en estado con_observaciones.'
            );
        }

        $datosCombinados = array_merge($solicitud->only([
            'empresa_nombre',
            'empresa_rut',
            'supervisor_empresa_nombre',
            'supervisor_empresa_email',
            'supervisor_empresa_telefono',
            'funciones_declaradas',
            'meses_experiencia_declarados',
        ]), $datos);

        $datosNormalizados = $this->validarYNormalizarPorModalidad(
            $solicitud->modalidad,
            $datosCombinados,
            $archivos,
            false
        );

        return DB::transaction(function () use ($solicitud, $estudiante, $datosNormalizados, $archivos, $comentario): Solicitud {
            $solicitud->fill($datosNormalizados);
            $solicitud->fecha_envio = now();
            $solicitud->save();

            $this->guardarArchivosAdjuntos($solicitud, $estudiante, $archivos);

            return $this->transicionarEstado(
                $solicitud,
                $estudiante,
                Solicitud::ESTADO_ENVIADA,
                $comentario ?? 'Observaciones subsanadas y documentación reenviada por el estudiante.'
            );
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, UploadedFile>  $archivos
     * @return array<string, mixed>
     */
    private function validarYNormalizarPorModalidad(
        string $modalidad,
        array $datos,
        array $archivos,
        bool $validarAdjuntosObligatorios
    ): array {
        if ($modalidad === Solicitud::MODALIDAD_CLINICA) {
            return [
                'empresa_nombre' => null,
                'empresa_rut' => null,
                'supervisor_empresa_nombre' => null,
                'supervisor_empresa_email' => null,
                'supervisor_empresa_telefono' => null,
                'funciones_declaradas' => $datos['funciones_declaradas'] ?? null,
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'meses_experiencia_declarados' => null,
                'modalidad_taller' => Solicitud::TALLER_GRUPAL,
            ];
        }

        $this->exigirCampos($datos, ['empresa_nombre']);

        if ($modalidad === Solicitud::MODALIDAD_CONVENCIONAL) {
            $this->exigirCampos($datos, [
                'empresa_rut',
                'supervisor_empresa_nombre',
                'supervisor_empresa_email',
            ]);

            if ($validarAdjuntosObligatorios && ! isset($archivos[DocumentoSolicitud::TIPO_FICHA_FIRMADA])) {
                throw new InvalidArgumentException(
                    'La modalidad convencional exige adjuntar el PDF de la ficha de inscripción firmada.'
                );
            }

            return [
                'empresa_nombre' => trim((string) $datos['empresa_nombre']),
                'empresa_rut' => trim((string) $datos['empresa_rut']),
                'supervisor_empresa_nombre' => trim((string) $datos['supervisor_empresa_nombre']),
                'supervisor_empresa_email' => trim((string) $datos['supervisor_empresa_email']),
                'supervisor_empresa_telefono' => isset($datos['supervisor_empresa_telefono'])
                    ? trim((string) $datos['supervisor_empresa_telefono'])
                    : null,
                'funciones_declaradas' => $datos['funciones_declaradas'] ?? null,
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'meses_experiencia_declarados' => null,
                'modalidad_taller' => Solicitud::TALLER_INDIVIDUAL,
            ];
        }

        // Convalidación
        $meses = isset($datos['meses_experiencia_declarados'])
            ? (int) $datos['meses_experiencia_declarados']
            : 0;

        if ($meses < Solicitud::MESES_MINIMOS_CONVALIDACION) {
            throw new InvalidArgumentException(
                'La modalidad de convalidación requiere acreditar un mínimo de 12 meses de experiencia laboral.'
            );
        }

        if ($validarAdjuntosObligatorios) {
            $tieneCertificado = isset($archivos[DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD])
                || isset($archivos[DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES]);

            if (! $tieneCertificado || ! isset($archivos[DocumentoSolicitud::TIPO_RTM_INICIAL])) {
                throw new InvalidArgumentException(
                    'La modalidad de convalidación exige certificado de antigüedad/cotizaciones (mín. 12 meses) y RTM inicial en PDF.'
                );
            }
        }

        return [
            'empresa_nombre' => trim((string) $datos['empresa_nombre']),
            'empresa_rut' => isset($datos['empresa_rut']) ? trim((string) $datos['empresa_rut']) : null,
            'supervisor_empresa_nombre' => isset($datos['supervisor_empresa_nombre'])
                ? trim((string) $datos['supervisor_empresa_nombre'])
                : null,
            'supervisor_empresa_email' => isset($datos['supervisor_empresa_email'])
                ? trim((string) $datos['supervisor_empresa_email'])
                : null,
            'supervisor_empresa_telefono' => isset($datos['supervisor_empresa_telefono'])
                ? trim((string) $datos['supervisor_empresa_telefono'])
                : null,
            'funciones_declaradas' => $datos['funciones_declaradas'] ?? null,
            'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
            'meses_experiencia_declarados' => $meses,
            'modalidad_taller' => Solicitud::TALLER_INDIVIDUAL,
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $campos
     */
    private function exigirCampos(array $datos, array $campos): void
    {
        foreach ($campos as $campo) {
            if (blank($datos[$campo] ?? null)) {
                throw new InvalidArgumentException("El campo '{$campo}' es obligatorio para esta modalidad.");
            }
        }
    }

    /**
     * @param  array<string, UploadedFile>  $archivos
     */
    private function guardarArchivosAdjuntos(Solicitud $solicitud, User $autor, array $archivos): void
    {
        foreach ($archivos as $tipoDocumento => $archivo) {
            if ($archivo instanceof UploadedFile) {
                $this->documentoPrivadoService->almacenarArchivoSubido($solicitud, $autor, $tipoDocumento, $archivo);
            }
        }
    }

    private function autorizarActorParaTransicion(
        Solicitud $solicitud,
        User $actor,
        string $estadoAnterior,
        string $nuevoEstado
    ): void {
        if ($actor->tieneRol(User::ROL_COORDINADOR, User::ROL_ADMIN)) {
            return;
        }

        $esDueno = $solicitud->estudiante_id === $actor->id;

        if ($esDueno && $estadoAnterior === Solicitud::ESTADO_CON_OBSERVACIONES && $nuevoEstado === Solicitud::ESTADO_ENVIADA) {
            return;
        }

        if ($esDueno && $nuevoEstado === Solicitud::ESTADO_ANULADA && $estadoAnterior !== Solicitud::ESTADO_APROBADA) {
            return;
        }

        throw new InvalidArgumentException(
            'El usuario no tiene permisos para ejecutar esta transición de estado.'
        );
    }

    private function aplicarReglasAprobacion(Solicitud $solicitud, User $actor): void
    {
        if ($solicitud->esConvencional()) {
            $solicitud->save();
            $this->seguroEscolarService->emitirParaSolicitud($solicitud, $actor);

            return;
        }

        if ($solicitud->esConvalidacion()) {
            if (($solicitud->meses_experiencia_declarados ?? 0) < Solicitud::MESES_MINIMOS_CONVALIDACION) {
                throw new InvalidArgumentException(
                    'No se puede aprobar una convalidación con menos de 12 meses de experiencia acreditada.'
                );
            }

            $solicitud->seguro_escolar_emitido = false;
            $solicitud->recordatorio_eva_enviado = true;
            $solicitud->save();
            $this->comprobanteInscripcionService->emitirParaSolicitud($solicitud, $actor);

            return;
        }

        // Clínica Tecnológica
        $solicitud->seguro_escolar_emitido = false;
        $solicitud->recordatorio_eva_enviado = false;
        $solicitud->save();
        $this->comprobanteInscripcionService->emitirParaSolicitud($solicitud, $actor);
    }

    private function desvincularDeGrupoSiCorresponde(Solicitud $solicitud): void
    {
        $membresia = $solicitud->membresiaGrupoTaller()->first();
        if (! $membresia) {
            return;
        }

        $grupo = GrupoTaller::find($membresia->grupo_taller_id);
        if ($grupo && $grupo->estado_grupo !== GrupoTaller::ESTADO_VALIDADO) {
            $this->grupoTallerService->salirDeGrupo($grupo, $solicitud);
        }
    }
}
