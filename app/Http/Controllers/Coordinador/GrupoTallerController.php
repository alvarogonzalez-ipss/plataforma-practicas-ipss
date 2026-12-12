<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Services\GrupoTallerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrupoTallerController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $this->extraerFiltros($request);
        $grupos = $this->construirConsultaFiltrada($filtros)
            ->orderByDesc('anio')
            ->orderBy('trimestre')
            ->orderBy('nombre_grupo')
            ->get();

        return view('coordinador.grupos.index', [
            'grupos' => $grupos,
            'filtros' => $filtros,
            'trimestres' => Solicitud::TRIMESTRES,
            'estadosGrupo' => GrupoTaller::ESTADOS_GRUPO,
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->extraerFiltros($request);
        $grupos = $this->construirConsultaFiltrada($filtros)
            ->orderByDesc('anio')
            ->orderBy('trimestre')
            ->orderBy('nombre_grupo')
            ->get();

        $nombreArchivo = 'nomina_grupos_taller_ipss_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($grupos): void {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                return;
            }

            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'ID Grupo',
                'Nombre Grupo',
                'Año',
                'Trimestre',
                'Estado Grupo',
                'Cantidad Integrantes',
                'Cupo Máximo',
                'Integrantes',
                'RUTs Integrantes',
                'Correos Integrantes',
            ], ';');

            foreach ($grupos as $grupo) {
                fputcsv($salida, [
                    $grupo->id,
                    $this->sanitizarCeldaCsv($grupo->nombre_grupo),
                    $grupo->anio,
                    $grupo->trimestre,
                    $grupo->estado_grupo,
                    $grupo->membresias_count,
                    $grupo->max_integrantes,
                    $this->sanitizarCeldaCsv($grupo->estudiantes->pluck('name')->join(' | ')),
                    $this->sanitizarCeldaCsv($grupo->estudiantes->pluck('rut')->filter()->join(' | ')),
                    $this->sanitizarCeldaCsv($grupo->estudiantes->pluck('email')->join(' | ')),
                ], ';');
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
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

    /**
     * @return array{anio: ?int, trimestre: mixed, estado_grupo: mixed}
     */
    private function extraerFiltros(Request $request): array
    {
        return [
            'anio' => $request->filled('anio') ? (int) $request->input('anio') : null,
            'trimestre' => $request->input('trimestre'),
            'estado_grupo' => $request->input('estado_grupo'),
        ];
    }

    /**
     * @param  array{anio: ?int, trimestre: mixed, estado_grupo: mixed}  $filtros
     * @return Builder<GrupoTaller>
     */
    private function construirConsultaFiltrada(array $filtros): Builder
    {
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
