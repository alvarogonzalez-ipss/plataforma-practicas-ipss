<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Services\GrupoTallerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class GrupoTallerController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'anio' => $request->filled('anio') ? (int) $request->input('anio') : null,
            'trimestre' => $request->input('trimestre'),
            'estado_grupo' => $request->input('estado_grupo'),
        ];

        $query = GrupoTaller::query()
            ->with(['estudiantes', 'solicitudes'])
            ->withCount('membresias');

        if ($filtros['anio'] !== null) {
            $query->where('anio', $filtros['anio']);
        }

        if (in_array($filtros['trimestre'], Solicitud::TRIMESTRES, true)) {
            $query->where('trimestre', $filtros['trimestre']);
        }

        if (in_array($filtros['estado_grupo'], GrupoTaller::ESTADOS_GRUPO, true)) {
            $query->where('estado_grupo', $filtros['estado_grupo']);
        }

        $grupos = $query->orderByDesc('anio')->orderBy('trimestre')->orderBy('nombre_grupo')->get();

        return view('coordinador.grupos.index', [
            'grupos' => $grupos,
            'filtros' => $filtros,
            'trimestres' => Solicitud::TRIMESTRES,
            'estadosGrupo' => GrupoTaller::ESTADOS_GRUPO,
        ]);
    }

    public function validar(
        Request $request,
        GrupoTaller $grupo,
        GrupoTallerService $grupoService
    ): RedirectResponse {
        Gate::authorize('validateGroup', $grupo);

        try {
            $grupoService->validarGrupo($grupo, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grupo' => $e->getMessage()]);
        }

        return redirect()
            ->route('coordinador.grupos.index')
            ->with('status', "El grupo '{$grupo->nombre_grupo}' fue validado formalmente.");
    }
}
