<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Http\Requests\Coordinador\TransicionarEstadoRequest;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class RevisionSolicitudController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'anio' => $request->filled('anio') ? (int) $request->input('anio') : null,
            'trimestre' => $request->input('trimestre'),
            'estado' => $request->input('estado'),
            'modalidad' => $request->input('modalidad'),
            'buscar' => trim((string) $request->input('buscar')),
        ];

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

        $solicitudes = $query->latest('fecha_envio')->paginate(15)->withQueryString();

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
}
