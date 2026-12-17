@extends('layouts.app')

@section('title', 'Panel Supervisor — Prácticas IPSS')

@section('content')
    <div class="card">
        <h1 style="margin-bottom:0.25rem;">Solicitudes Asignadas a Supervisión</h1>
        <p class="muted" style="margin:0;">Seguimiento de estudiantes bajo tu supervisión académica.</p>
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
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $sol)
                        <tr>
                            <td data-label="#">#{{ $sol->id }}</td>
                            <td data-label="Estudiante"><div class="cell-content">{{ $sol->estudiante->name }}</div></td>
                            <td data-label="Período">{{ $sol->anio }} {{ $sol->trimestre }}</td>
                            <td data-label="Modalidad">{{ strtoupper(str_replace('_', ' ', $sol->modalidad)) }}</td>
                            <td data-label="Estado">@include('partials.estado-badge', ['estado' => $sol->estado])</td>
                            <td data-label="Acción" class="td-actions">
                                <div class="table-actions">
                                    <a href="{{ route('supervisor.solicitudes.show', $sol) }}" class="btn btn-primary btn-sm">Ver Detalle</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" data-empty="true">Aún no tienes prácticas asignadas para supervisión.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem;">{{ $solicitudes->links() }}</div>
    </div>
@endsection
