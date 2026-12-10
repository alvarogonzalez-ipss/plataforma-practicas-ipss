<?php

namespace App\Http\Controllers\Estudiante;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estudiante\StoreSolicitudRequest;
use App\Http\Requests\Estudiante\SubsanarSolicitudRequest;
use App\Models\Solicitud;
use App\Services\SolicitudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class SolicitudController extends Controller
{
    public function index(Request $request): View
    {
        $solicitudes = $request->user()
            ->solicitudes()
            ->with([
                'documentos' => fn ($q) => $q->orderByDesc('version')->orderByDesc('id'),
                'historialEstados.usuario',
                'membresiaGrupoTaller.grupoTaller.estudiantes',
                'supervisor',
            ])
            ->latest('id')
            ->get();

        return view('estudiante.panel', [
            'solicitudes' => $solicitudes,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Solicitud::class);

        $modalidadInicial = in_array($request->query('modalidad'), Solicitud::MODALIDADES, true)
            ? $request->query('modalidad')
            : Solicitud::MODALIDAD_CONVENCIONAL;

        return view('estudiante.solicitudes.create', [
            'modalidadInicial' => $modalidadInicial,
            'trimestres' => Solicitud::TRIMESTRES,
            'modalidades' => Solicitud::MODALIDADES,
        ]);
    }

    public function store(StoreSolicitudRequest $request, SolicitudService $solicitudService): RedirectResponse
    {
        try {
            $solicitud = $solicitudService->crearSolicitud(
                $request->user(),
                $request->validated(),
                $request->archivosAdjuntos()
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['solicitud' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.solicitudes.show', $solicitud)
            ->with('status', 'Tu solicitud fue enviada correctamente y se encuentra en trazabilidad.');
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

        return view('estudiante.solicitudes.show', [
            'solicitud' => $solicitud,
        ]);
    }

    public function subsanar(
        SubsanarSolicitudRequest $request,
        Solicitud $solicitud,
        SolicitudService $solicitudService
    ): RedirectResponse {
        try {
            $solicitudService->subsanarObservaciones(
                $solicitud,
                $request->user(),
                $request->validated(),
                $request->archivosAdjuntos(),
                $request->validated('comentario')
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['subsanacion' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.solicitudes.show', $solicitud)
            ->with('status', 'Observaciones subsanadas. La solicitud volvió a estado enviada.');
    }

    public function anular(
        Request $request,
        Solicitud $solicitud,
        SolicitudService $solicitudService
    ): RedirectResponse {
        Gate::authorize('anular', $solicitud);

        try {
            $solicitudService->transicionarEstado(
                $solicitud,
                $request->user(),
                Solicitud::ESTADO_ANULADA,
                trim((string) $request->input('motivo')) ?: 'Anulada por el estudiante.'
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['solicitud' => $e->getMessage()]);
        }

        return redirect()
            ->route('estudiante.panel')
            ->with('status', 'La solicitud fue anulada.');
    }
}
