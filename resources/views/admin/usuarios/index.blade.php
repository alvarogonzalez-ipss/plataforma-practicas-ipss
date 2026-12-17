@extends('layouts.app')

@section('title', 'Gestión de Usuarios y Roles — Admin IPSS')

@section('content')
    <div class="card page-header">
        <div class="page-header-text">
            <h1 style="margin:0;">Gestión de Usuarios y Roles Institucionales</h1>
            <p class="muted" style="margin:0;">Asigna roles (Coordinador, Supervisor, Admin, Estudiante) y controla cuentas activas.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.usuarios.create') }}" class="btn btn-primary">+ Registrar Usuario</a>
            <a href="{{ route('admin.panel') }}" class="btn btn-secondary">Volver a Panel Admin</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.usuarios.index') }}" class="grid-4 filter-form">
            <div>
                <label for="rol">Rol</label>
                <select id="rol" name="rol">
                    <option value="">Todos</option>
                    @foreach($roles as $rol)
                        <option value="{{ $rol }}" @selected($filtros['rol'] === $rol)>{{ ucfirst($rol) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="activo">Estado</label>
                <select id="activo" name="activo">
                    <option value="">Todos</option>
                    <option value="1" @selected($filtros['activo'] === '1')>Activos</option>
                    <option value="0" @selected($filtros['activo'] === '0')>Desactivados</option>
                </select>
            </div>
            <div>
                <label for="buscar">Buscar (Nombre, RUT o Correo)</label>
                <input id="buscar" name="buscar" type="text" value="{{ $filtros['buscar'] }}" placeholder="Ej: @ipss.cl">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table-mobile-cards">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>RUT</th>
                        <th>Rol</th>
                        <th>Carrera / Nivel</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $usuario)
                        <tr>
                            <td data-label="Usuario">
                                <div class="cell-content">
                                    <strong>{{ $usuario->name }}</strong><br>
                                    <span class="muted">{{ $usuario->email }}</span>
                                </div>
                            </td>
                            <td data-label="RUT">{{ $usuario->rut ?? '—' }}</td>
                            <td data-label="Rol"><span class="badge badge-neutral">{{ strtoupper($usuario->rol) }}</span></td>
                            <td data-label="Carrera / Nivel">
                                <div class="cell-content">
                                    {{ $usuario->carrera ?? '—' }}
                                    @if($usuario->nivel_formativo)
                                        <br><span class="muted">{{ ucfirst($usuario->nivel_formativo) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Estado">
                                @if($usuario->activo)
                                    <span class="badge badge-aprobada">Activo</span>
                                @else
                                    <span class="badge badge-rechazada">Inactivo</span>
                                @endif
                            </td>
                            <td data-label="Acciones" class="td-actions">
                                <div class="table-actions">
                                    <a href="{{ route('admin.usuarios.edit', $usuario) }}" class="btn btn-secondary btn-sm">Editar</a>
                                    @if(auth()->user()->can('toggleActive', $usuario))
                                        <form method="POST" action="{{ route('admin.usuarios.toggle', $usuario) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn {{ $usuario->activo ? 'btn-danger' : 'btn-success' }} btn-sm">
                                                {{ $usuario->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" data-empty="true">No se encontraron usuarios con esos filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:1rem;">
            {{ $usuarios->links() }}
        </div>
    </div>
@endsection
