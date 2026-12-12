<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Coordinador\TransicionarEstadoRequest;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\SolicitudService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevisionSolicitudController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->extraerFiltros($request);
        $solicitudes = $this->construirConsultaFiltrada($filtros)
            ->latest('fecha_envio')
            ->paginate(15)
            ->withQueryString();

        $resumenEstados = Solicitud::query()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return view('coordinador.panel', [
            'solicitudes' => $solicitudes,
            'filtros' => $filtros,
            'resumenEstados' => $resumenEstados,
            'trimestres' => Solicitud::TRIMESTRES,
            'estados' => Solicitud::ESTADOS,
            'modalidades' => Solicitud::MODALIDADES,
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->extraerFiltros($request);
        $solicitudes = $this->construirConsultaFiltrada($filtros)
            ->latest('fecha_envio')
            ->get();

        $nombreArchivo = 'nomina_solicitudes_ipss_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($solicitudes): void {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                return;
            }

            // UTF-8 BOM para apertura directa en Excel (es-CL)
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'ID Solicitud',
                'Año',
                'Trimestre',
                'Modalidad',
                'Estado',
                'Modalidad Taller',
                'Estudiante',
                'RUT Estudiante',
                'Correo Institucional',
                'Carrera',
                'Empresa',
                'RUT Empresa',
                'Horas',
                'Meses Experiencia',
                'Seguro Escolar Emitido',
                'Recordatorio EVA',
                'Grupo Taller',
                'Supervisor Académico',
                'Revisado Por',
                'Fecha Envío',
                'Fecha Resolución',
            ], ';');

            foreach ($solicitudes as $sol) {
                fputcsv($salida, [
                    $sol->id,
                    $sol->anio,
                    $sol->trimestre,
                    $sol->modalidad,
                    $sol->estado,
                    $sol->modalidad_taller,
                    $this->sanitizarCeldaCsv($sol->estudiante?->name),
                    $this->sanitizarCeldaCsv($sol->estudiante?->rut),
                    $this->sanitizarCeldaCsv($sol->estudiante?->email),
                    $this->sanitizarCeldaCsv($sol->estudiante?->carrera),
                    $this->sanitizarCeldaCsv($sol->empresa_nombre),
                    $this->sanitizarCeldaCsv($sol->empresa_rut),
                    $sol->horas_requeridas,
                    $sol->meses_experiencia_declarados ?? '',
                    $sol->seguro_escolar_emitido ? 'Sí' : 'No',
                    $sol->recordatorio_eva_enviado ? 'Sí' : 'No',
                    $this->sanitizarCeldaCsv($sol->membresiaGrupoTaller?->grupoTaller?->nombre_grupo),
                    $this->sanitizarCeldaCsv($sol->supervisor?->name),
                    $this->sanitizarCeldaCsv($sol->revisor?->name),
                    $sol->fecha_envio?->format('Y-m-d H:i') ?? '',
                    $sol->fecha_resolucion?->format('Y-m-d H:i') ?? '',
                ], ';');
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Solicitud $solicitud): View
    {
        Gate::authorize('view', $solicitud);

        $solicitud->load([
            'estudiante',
            'supervisor',
            'revisor',
            'documentos' => fn ($q) => $q->orderBy('tipo_documento')->orderByDesc('version'),
            'historialEstados.usuario',
            'membresiaGrupoTaller.grupoTaller.estudiantes',
        ]);

        $supervisores = User::where('rol', User::ROL_SUPERVISOR)
            ->where('activo', true)
            ->orderBy('name')
            ->get();

        return view('coordinador.solicitudes.show', [
            'solicitud' => $solicitud,
            'supervisores' => $supervisores,
            'transicionesDisponibles' => SolicitudService::TRANSICIONES_VALIDAS[$solicitud->estado] ?? [],
        ]);
    }

    public function transicionar(
        TransicionarEstadoRequest $request,
        Solicitud $solicitud,
        SolicitudService $solicitudService
    ): RedirectResponse {
        $datos = $request->validated();
        $supervisor = ! empty($datos['supervisor_id'])
            ? User::find($datos['supervisor_id'])
            : null;

        try {
            $solicitudService->transicionarEstado(
                $solicitud,
                $request->user(),
                $datos['estado_nuevo'],
                $datos['motivo_u_observacion'] ?? null,
                $supervisor
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['transicion' => $e->getMessage()]);
        }

        return redirect()
            ->route('coordinador.solicitudes.show', $solicitud)
            ->with('status', 'El estado de la solicitud se actualizó correctamente.');
    }

    /**
     * @return array{anio: ?int, trimestre: mixed, estado: mixed, modalidad: mixed, buscar: string}
     */
    private function extraerFiltros(Request $request): array
    {
        return [
            'anio' => $request->filled('anio') ? (int) $request->input('anio') : null,
            'trimestre' => $request->input('trimestre'),
            'estado' => $request->input('estado'),
            'modalidad' => $request->input('modalidad'),
            'buscar' => trim((string) $request->input('buscar')),
        ];
    }

    /**
     * @param  array{anio: ?int, trimestre: mixed, estado: mixed, modalidad: mixed, buscar: string}  $filtros
     * @return Builder<Solicitud>
     */
    private function construirConsultaFiltrada(array $filtros): Builder
    {
        $query = Solicitud::query()
            ->with(['estudiante', 'supervisor', 'revisor', 'membresiaGrupoTaller.grupoTaller']);

        if ($filtros['anio'] !== null) {
            $query->where('anio', $filtros['anio']);
        }

        if (in_array($filtros['trimestre'], Solicitud::TRIMESTRES, true)) {
            $query->where('trimestre', $filtros['trimestre']);
        }

        if (in_array($filtros['estado'], Solicitud::ESTADOS, true)) {
            $query->porEstado($filtros['estado']);
        }

        if (in_array($filtros['modalidad'], Solicitud::MODALIDADES, true)) {
            $query->porModalidad($filtros['modalidad']);
        }

        if ($filtros['buscar'] !== '') {
            $termino = '%'.$filtros['buscar'].'%';
            $query->whereHas('estudiante', function ($q) use ($termino): void {
                $q->where('name', 'like', $termino)
                    ->orWhere('rut', 'like', $termino)
                    ->orWhere('email', 'like', $termino);
            });
        }

        return $query;
    }

    private function sanitizarCeldaCsv(?string $valor): string
    {
        $texto = (string) ($valor ?? '');
        if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$texto;
        }

        return $texto;
    }
}
