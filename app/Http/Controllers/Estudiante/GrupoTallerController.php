<?php

namespace App\Http\Controllers\Estudiante;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estudiante\StoreGrupoTallerRequest;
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
        $solicitudClinica = $request->user()
            ->solicitudes()
            ->porModalidad(Solicitud::MODALIDAD_CLINICA)
            ->whereNotIn('estado', [Solicitud::ESTADO_RECHAZADA, Solicitud::ESTADO_ANULADA])
            ->with('membresiaGrupoTaller.grupoTaller.estudiantes')
            ->latest('id')
            ->first();

        $gruposDisponibles = collect();

        if ($solicitudClinica !== null) {
            $gruposDisponibles = GrupoTaller::where('anio', $solicitudClinica->anio)
                ->where('trimestre', $solicitudClinica->trimestre)
                ->with('estudiantes')
                ->withCount('membresias')
                ->orderBy('nombre_grupo')
                ->get();
        }

        return view('estudiante.grupos.index', [
            'solicitudClinica' => $solicitudClinica,
            'gruposDisponibles' => $gruposDisponibles,
        ]);
    }

    public function store(StoreGrupoTallerRequest $request, GrupoTallerService $grupoService): RedirectResponse
    {
        $solicitud = $request->user()
            ->solicitudes()
            ->findOrFail($request->validated('solicitud_id'));

        Gate::authorize('create', [GrupoTaller::class, $solicitud]);

        try {
            $grupoService->crearGrupo($solicitud, $request->validated('nombre_grupo'));
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['grupo' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.grupos.index')
            ->with('status', 'Grupo de Taller de Integración creado. Recuerda reunir entre 2 y 3 integrantes.');
    }

    public function unirse(
        Request $request,
        GrupoTaller $grupo,
        GrupoTallerService $grupoService
    ): RedirectResponse {
        $datos = $request->validate([
            'solicitud_id' => ['required', 'integer', 'exists:solicitudes,id'],
        ]);

        $solicitud = $request->user()->solicitudes()->findOrFail($datos['solicitud_id']);

        Gate::authorize('join', [$grupo, $solicitud]);

        try {
            $grupoService->unirseAGrupo($grupo, $solicitud);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grupo' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.grupos.index')
            ->with('status', 'Te uniste correctamente al grupo de Taller de Integración.');
    }

    public function salir(
        Request $request,
        GrupoTaller $grupo,
        GrupoTallerService $grupoService
    ): RedirectResponse {
        $datos = $request->validate([
            'solicitud_id' => ['required', 'integer', 'exists:solicitudes,id'],
        ]);

        $solicitud = $request->user()->solicitudes()->findOrFail($datos['solicitud_id']);

        Gate::authorize('leave', [$grupo, $solicitud]);

        try {
            $grupoService->salirDeGrupo($grupo, $solicitud);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['grupo' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.grupos.index')
            ->with('status', 'Has salido del grupo de Taller de Integración.');
    }
}
