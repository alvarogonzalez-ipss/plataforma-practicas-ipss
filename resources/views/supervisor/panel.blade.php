@extends('layouts.app')

@section('title', 'Panel Supervisor — Prácticas IPSS')

@section('content')
    <div class="card">
        <h1 style="margin-bottom:0.25rem;">Solicitudes Asignadas a Supervisión</h1>
        <p class="muted" style="margin:0;">Seguimiento de estudiantes bajo tu supervisión académica.</p>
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
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse($solicitudes as $sol)
                    <tr>
                        <td>{{ $sol->id }}</td>
                        <td>{{ $sol->estudiante->name }}</td>
                        <td>{{ $sol->anio }} {{ $sol->trimestre }}</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $sol->modalidad)) }}</td>
                        <td>@include('partials.estado-badge', ['estado' => $sol->estado])</td>
                        <td>
                            <a href="{{ route('supervisor.solicitudes.show', $sol) }}" class="btn btn-primary btn-sm">Ver Detalle</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted">Aún no tienes prácticas asignadas para supervisión.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:1rem;">{{ $solicitudes->links() }}</div>
    </div>
@endsection
