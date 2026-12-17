@extends('layouts.app')

@section('title', 'Bandeja de Coordinación — Prácticas IPSS')

@section('content')
    <div class="card page-header">
        <div class="page-header-text">
            <h1 style="margin:0;">Bandeja de Revisión — Coordinación IPSS</h1>
            <p class="muted" style="margin:0;">Gestión de solicitudes por trimestre (T1 Técnicos / T3 Ingenierías) y modalidad.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('coordinador.solicitudes.exportar', request()->query()) }}" class="btn btn-success">Exportar Nómina CSV</a>
            <a href="{{ route('coordinador.grupos.index') }}" class="btn btn-secondary">Gestionar Grupos Clínica</a>
        </div>
    </div>

    <div class="kpi-grid">
        @foreach($estados as $est)
            <div class="card kpi-card">
                <div class="kpi-label">{{ mb_strtoupper(\App\Models\Solicitud::etiquetaEstado($est)) }}</div>
                <div class="kpi-value">{{ $resumenEstados[$est] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form method="GET" action="{{ route('coordinador.panel') }}" class="grid-4 filter-form">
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
            <div class="span-2">
                <label for="buscar">Buscar estudiante (Nombre, RUT o Correo)</label>
                <input id="buscar" name="buscar" type="text" value="{{ $filtros['buscar'] }}" placeholder="Ej: Camila, 20.111...">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('coordinador.panel') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table-mobile-cards">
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
                            <td data-label="#">#{{ $sol->id }}</td>
                            <td data-label="Estudiante">
                                <div class="cell-content">
                                    <strong>{{ $sol->estudiante->name }}</strong><br>
                                    <span class="muted">{{ $sol->estudiante->rut ?? $sol->estudiante->email }}</span>
                                </div>
                            </td>
                            <td data-label="Período">{{ $sol->anio }} {{ $sol->trimestre }}</td>
                            <td data-label="Modalidad">{{ strtoupper(str_replace('_', ' ', $sol->modalidad)) }}</td>
                            <td data-label="Estado">@include('partials.estado-badge', ['estado' => $sol->estado])</td>
                            <td data-label="Fecha Envío">{{ $sol->fecha_envio?->format('d/m/Y') ?? '—' }}</td>
                            <td data-label="Acción" class="td-actions">
                                <div class="table-actions">
                                    <a href="{{ route('coordinador.solicitudes.show', $sol) }}" class="btn btn-primary btn-sm">Revisar</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted" data-empty="true">No hay solicitudes que coincidan con los filtros aplicados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:1rem;">
            {{ $solicitudes->links() }}
        </div>
    </div>
@endsection
