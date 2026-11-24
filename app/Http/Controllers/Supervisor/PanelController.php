<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Solicitud;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(Request $request): View
    {
        $solicitudes = $request->user()
            ->solicitudesSupervisadas()
            ->with(['estudiante', 'documentos'])
            ->latest('fecha_envio')
            ->paginate(15);

        return view('supervisor.panel', [
            'solicitudes' => $solicitudes,
        ]);
    }

    public function show(Solicitud $solicitud): View
    {
        Gate::authorize('view', $solicitud);

        $solicitud->load([
            'estudiante',
            'revisor',
            'documentos' => fn ($q) => $q->orderBy('tipo_documento')->orderByDesc('version'),
            'historialEstados.usuario',
            'membresiaGrupoTaller.grupoTaller.estudiantes',
        ]);

        return view('supervisor.solicitudes.show', [
            'solicitud' => $solicitud,
        ]);
    }
}
