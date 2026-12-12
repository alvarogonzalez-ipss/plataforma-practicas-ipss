<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(): View
    {
        return view('admin.panel', [
            'totalUsuarios' => User::where('activo', true)->count(),
            'usuariosPorRol' => User::selectRaw('rol, COUNT(*) as total')->groupBy('rol')->pluck('total', 'rol'),
            'solicitudesPorEstado' => Solicitud::selectRaw('estado, COUNT(*) as total')->groupBy('estado')->pluck('total', 'estado'),
            'solicitudesPorModalidad' => Solicitud::selectRaw('modalidad, COUNT(*) as total')->groupBy('modalidad')->pluck('total', 'modalidad'),
            'totalGrupos' => GrupoTaller::count(),
        ]);
    }
}
