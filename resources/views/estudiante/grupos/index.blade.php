@extends('layouts.app')

@section('title', 'Grupos de Taller — Clínica Tecnológica IPSS')

@section('content')
    <div class="card page-header">
        <div class="page-header-text">
            <h1 style="margin:0;">Grupos de Taller — Clínica Tecnológica</h1>
            <p class="muted" style="margin:0;">Los equipos de Taller de Integración deben contar estrictamente con entre <strong>2 y 3 integrantes</strong>.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('estudiante.panel') }}" class="btn btn-secondary btn-sm">Volver a Mis Solicitudes</a>
        </div>
    </div>

    @if(!$solicitudClinica)
        <div class="card">
            <p class="muted">Para crear o unirte a un grupo de Taller debes tener una solicitud activa en modalidad <strong>Clínica Tecnológica</strong>.</p>
            <a href="{{ route('estudiante.solicitudes.create', ['modalidad' => 'clinica_tecnologica']) }}" class="btn btn-primary">
                Postular a Clínica Tecnológica
            </a>
        </div>
    @else
        @php $miGrupo = $solicitudClinica->membresiaGrupoTaller?->grupoTaller; @endphp

        @if($miGrupo)
            <div class="card">
                <h2>Tu Grupo Actual: {{ $miGrupo->nombre_grupo }}</h2>
                <p>
                    Período: <strong>{{ $miGrupo->anio }} {{ $miGrupo->trimestre }}</strong> |
                    Estado: <strong>{{ strtoupper(str_replace('_', ' ', $miGrupo->estado_grupo)) }}</strong> |
                    Integrantes: <strong>{{ $miGrupo->estudiantes->count() }} / {{ $miGrupo->max_integrantes }}</strong>
                </p>
                <ul>
                    @foreach($miGrupo->estudiantes as $integrante)
                        <li>{{ $integrante->name }} ({{ $integrante->email }})</li>
                    @endforeach
                </ul>

                @can('leave', [$miGrupo, $solicitudClinica])
                    <form method="POST" action="{{ route('estudiante.grupos.salir', $miGrupo) }}">
                        @csrf
                        <input type="hidden" name="solicitud_id" value="{{ $solicitudClinica->id }}">
                        <button type="submit" class="btn btn-danger btn-sm">Salir del Grupo</button>
                    </form>
                @endcan
            </div>
        @else
            <div class="card">
                <h2>Crear un Nuevo Grupo ({{ $solicitudClinica->anio }} {{ $solicitudClinica->trimestre }})</h2>
                <form method="POST" action="{{ route('estudiante.grupos.store') }}" style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:flex-end;">
                    @csrf
                    <input type="hidden" name="solicitud_id" value="{{ $solicitudClinica->id }}">
                    <div style="flex:1 1 220px; min-width:0;">
                        <label for="nombre_grupo">Nombre del Equipo</label>
                        <input id="nombre_grupo" name="nombre_grupo" type="text" value="{{ old('nombre_grupo') }}" required maxlength="100" placeholder="Ej: Clínica TI — Equipo Alpha">
                    </div>
                    <button type="submit" class="btn btn-primary">Crear Grupo</button>
                </form>
            </div>
        @endif

        <div class="card">
            <h3>Grupos Registrados en {{ $solicitudClinica->anio }} {{ $solicitudClinica->trimestre }}</h3>
            @if($gruposDisponibles->isEmpty())
                <p class="muted">Aún no existen grupos creados para este período.</p>
            @else
                <div class="table-responsive">
                    <table class="table-mobile-cards">
                        <thead>
                            <tr>
                                <th>Grupo</th>
                                <th>Cupos</th>
                                <th>Estado</th>
                                <th>Integrantes</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($gruposDisponibles as $grupo)
                                <tr>
                                    <td data-label="Grupo"><strong>{{ $grupo->nombre_grupo }}</strong></td>
                                    <td data-label="Cupos">{{ $grupo->membresias_count }} / {{ $grupo->max_integrantes }}</td>
                                    <td data-label="Estado">{{ strtoupper(str_replace('_', ' ', $grupo->estado_grupo)) }}</td>
                                    <td data-label="Integrantes"><div class="cell-content">{{ $grupo->estudiantes->pluck('name')->join(', ') }}</div></td>
                                    <td data-label="Acción" class="td-actions">
                                        <div class="table-actions">
                                            @if(!$miGrupo && auth()->user()->can('join', [$grupo, $solicitudClinica]))
                                                <form method="POST" action="{{ route('estudiante.grupos.unirse', $grupo) }}" style="margin:0;">
                                                    @csrf
                                                    <input type="hidden" name="solicitud_id" value="{{ $solicitudClinica->id }}">
                                                    <button type="submit" class="btn btn-primary btn-sm">Unirse</button>
                                                </form>
                                            @elseif($miGrupo && $miGrupo->id === $grupo->id)
                                                <span class="badge badge-aprobada">Tu grupo</span>
                                            @else
                                                <span class="muted">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
