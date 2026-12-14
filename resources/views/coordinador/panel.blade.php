@extends('layouts.app')

@section('title', 'Bandeja de Coordinación — Prácticas IPSS')

@section('content')
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
            <h1 style="margin:0;">Bandeja de Revisión — Coordinación IPSS</h1>
            <p class="muted" style="margin:0;">Gestión de solicitudes por trimestre (T1 Técnicos / T3 Ingenierías) y modalidad.</p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="{{ route('coordinador.solicitudes.exportar', request()->query()) }}" class="btn btn-success">Exportar Nómina CSV</a>
            <a href="{{ route('coordinador.grupos.index') }}" class="btn btn-secondary">Gestionar Grupos Clínica</a>
        </div>
    </div>

    <div class="grid-4" style="margin-bottom:1.25rem;">
        @foreach($estados as $est)
            <div class="card" style="margin-bottom:0; text-align:center;">
                <div class="muted">{{ mb_strtoupper(\App\Models\Solicitud::etiquetaEstado($est)) }}</div>
                <div style="font-size:1.5rem; font-weight:700; color:#0f3d6e;">{{ $resumenEstados[$est] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" action="{{ route('coordinador.panel') }}" class="grid-4" style="align-items:flex-end;">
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
                <label for="modalidad">Modalidad</label>
                <select id="modalidad" name="modalidad">
                    <option value="">Todas</option>
                    @foreach($modalidades as $mod)
                        <option value="{{ $mod }}" @selected($filtros['modalidad'] === $mod)>{{ strtoupper(str_replace('_', ' ', $mod)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    @foreach($estados as $est)
                        <option value="{{ $est }}" @selected($filtros['estado'] === $est)>{{ \App\Models\Solicitud::etiquetaEstado($est) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="grid-column: span 2;">
                <label for="buscar">Buscar estudiante (Nombre, RUT o Correo)</label>
                <input id="buscar" name="buscar" type="text" value="{{ $filtros['buscar'] }}" placeholder="Ej: Camila, 20.111...">
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('coordinador.panel') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Estudiante</th>
                    <th>Período</th>
                    <th>Modalidad</th>
                    <th>Estado</th>
                    <th>Fecha Envío</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($solicitudes as $sol)
                    <tr>
                        <td>{{ $sol->id }}</td>
                        <td>
                            <strong>{{ $sol->estudiante->name }}</strong><br>
                            <span class="muted">{{ $sol->estudiante->rut ?? $sol->estudiante->email }}</span>
                        </td>
                        <td>{{ $sol->anio }} {{ $sol->trimestre }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $sol->modalidad)) }}</td>
                        <td>@include('partials.estado-badge', ['estado' => $sol->estado])</td>
                        <td>{{ $sol->fecha_envio?->format('d/m/Y') }}</td>
                        <td>
                            <a href="{{ route('coordinador.solicitudes.show', $sol) }}" class="btn btn-primary btn-sm">Revisar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">No hay solicitudes que coincidan con los filtros aplicados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:1rem;">
            {{ $solicitudes->links() }}
        </div>
    </div>
@endsection
