@extends('layouts.app')

@section('title', 'Gestión de Usuarios y Roles — Admin IPSS')

@section('content')
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
            <h1 style="margin:0;">Gestión de Usuarios y Roles Institucionales</h1>
            <p class="muted" style="margin:0;">Asigna roles (Coordinador, Supervisor, Admin, Estudiante) y controla cuentas activas.</p>
        </div>
        <div style="display:flex; gap:0.5rem;">
            <a href="{{ route('admin.usuarios.create') }}" class="btn btn-primary">+ Registrar Usuario</a>
            <a href="{{ route('admin.panel') }}" class="btn btn-secondary">Volver a Panel Admin</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.usuarios.index') }}" class="grid-4" style="align-items:flex-end;">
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
            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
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
                        <td>
                            <strong>{{ $usuario->name }}</strong><br>
                            <span class="muted">{{ $usuario->email }}</span>
                        </td>
                        <td>{{ $usuario->rut ?? '—' }}</td>
                        <td><span class="badge badge-neutral">{{ strtoupper($usuario->rol) }}</span></td>
                        <td>
                            {{ $usuario->carrera ?? '—' }}
                            @if($usuario->nivel_formativo)
                                <br><span class="muted">{{ ucfirst($usuario->nivel_formativo) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($usuario->activo)
                                <span class="badge badge-aprobada">Activo</span>
                            @else
                                <span class="badge badge-rechazada">Inactivo</span>
                            @endif
                        </td>
                        <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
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
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted">No se encontraron usuarios con esos filtros.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top:1rem;">
            {{ $usuarios->links() }}
        </div>
    </div>
@endsection
