@extends('layouts.app')

@section('title', 'Grupos Taller — Coordinación IPSS')

@section('content')
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
            <h1 style="margin:0;">Grupos de Taller de Integración (Clínica Tecnológica)</h1>
            <p class="muted" style="margin:0;">Validación de equipos conformados por 2 a 3 integrantes.</p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="{{ route('coordinador.grupos.exportar', request()->query()) }}" class="btn btn-success btn-sm">Exportar Grupos CSV</a>
            <a href="{{ route('coordinador.panel') }}" class="btn btn-secondary btn-sm">Volver a Bandeja</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('coordinador.grupos.index') }}" class="grid-4" style="align-items:flex-end;">
            <div>
                <label for="anio">Año</label>
                <input id="anio" name="anio" type="number" value="{{ $filtros['anio'] }}" placeholder="2026">
            </div>
            <div>
                <label for="trimestre">Trimestre</label>
                <select id="trimestre" name="trimestre">
                    <option value="">Todos</option>
                    @foreach($trimestres as $trim)
                        <option value="{{ $trim }}" @selected($filtros['trimestre'] === $trim)>{{ $trim }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="estado_grupo">Estado Grupo</label>
                <select id="estado_grupo" name="estado_grupo">
                    <option value="">Todos</option>
                    @foreach($estadosGrupo as $eg)
                        <option value="{{ $eg }}" @selected($filtros['estado_grupo'] === $eg)>{{ strtoupper(str_replace('_', ' ', $eg)) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('coordinador.grupos.index') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Grupo</th>
                    <th>Período</th>
                    <th>Integrantes</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($grupos as $grupo)
                    <tr>
                        <td><strong>{{ $grupo->nombre_grupo }}</strong></td>
                        <td>{{ $grupo->anio }} {{ $grupo->trimestre }}</td>
                        <td>
                            <strong>{{ $grupo->membresias_count }} / {{ $grupo->max_integrantes }}</strong><br>
                            <span class="muted">{{ $grupo->estudiantes->pluck('name')->join(', ') }}</span>
                        </td>
                        <td>{{ strtoupper(str_replace('_', ' ', $grupo->estado_grupo)) }}</td>
                        <td>
                            @if($grupo->estado_grupo === 'validado')
                                <span class="badge badge-aprobada">Validado</span>
                            @elseif(auth()->user()->can('validateGroup', $grupo))
                                <form method="POST" action="{{ route('coordinador.grupos.validar', $grupo) }}" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Validar Grupo</button>
                                </form>
                            @else
                                <span class="muted">Requiere 2–3 integrantes</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">No hay grupos registrados con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
