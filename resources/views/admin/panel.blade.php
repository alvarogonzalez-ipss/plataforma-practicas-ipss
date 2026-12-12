@extends('layouts.app')

@section('title', 'Panel Administrador — Prácticas IPSS')

@section('content')
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
            <h1 style="margin:0;">Panel General de Administración IPSS</h1>
            <p class="muted" style="margin:0;">Resumen consolidado de usuarios activos, postulaciones y grupos de taller.</p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="{{ route('admin.usuarios.index') }}" class="btn btn-primary">Gestionar Usuarios y Roles</a>
            <a href="{{ route('coordinador.panel') }}" class="btn btn-secondary">Ir a Bandeja Coordinación</a>
            <a href="{{ route('coordinador.grupos.index') }}" class="btn btn-secondary">Ver Grupos Taller</a>
        </div>
    </div>

    <div class="grid-4" style="margin-bottom:1.25rem;">
        <div class="card" style="margin-bottom:0;">
            <div class="muted">Usuarios Activos</div>
            <div style="font-size:1.5rem; font-weight:700; color:#0f3d6e;">{{ $totalUsuarios }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="muted">Grupos Taller</div>
            <div style="font-size:1.5rem; font-weight:700; color:#0f3d6e;">{{ $totalGrupos }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="muted">Aprobadas</div>
            <div style="font-size:1.5rem; font-weight:700; color:#047857;">{{ $solicitudesPorEstado['aprobada'] ?? 0 }}</div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="muted">Pendientes (Enviada/Revisión)</div>
            <div style="font-size:1.5rem; font-weight:700; color:#b45309;">{{ ($solicitudesPorEstado['enviada'] ?? 0) + ($solicitudesPorEstado['en_revision'] ?? 0) }}</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>Usuarios por Rol</h3>
            <ul>
                @foreach($usuariosPorRol as $rol => $total)
                    <li><strong>{{ ucfirst($rol) }}:</strong> {{ $total }}</li>
                @endforeach
            </ul>
        </div>
        <div class="card">
            <h3>Solicitudes por Modalidad</h3>
            <ul>
                @foreach($solicitudesPorModalidad as $mod => $total)
                    <li><strong>{{ strtoupper(str_replace('_', ' ', $mod)) }}:</strong> {{ $total }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
