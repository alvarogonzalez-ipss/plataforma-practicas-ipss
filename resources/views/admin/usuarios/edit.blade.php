@extends('layouts.app')

@section('title', "Editar Usuario {$usuario->name} — Admin IPSS")

@section('content')
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h1 style="margin:0;">Editar Usuario: {{ $usuario->name }}</h1>
            <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary btn-sm">Volver al listado</a>
        </div>
        <p class="muted">Correo institucional: <strong>{{ $usuario->email }}</strong></p>

        <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}">
            @csrf
            @method('PUT')

            <div class="grid-2">
                <div class="form-group">
                    <label for="name">Nombre Completo</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $usuario->name) }}" required>
                </div>
                <div class="form-group">
                    <label for="rut">RUT</label>
                    <input id="rut" name="rut" type="text" value="{{ old('rut', $usuario->rut) }}">
                </div>
                <div class="form-group">
                    <label for="rol">Rol Institucional</label>
                    <select id="rol" name="rol" required>
                        @foreach($roles as $rol)
                            <option value="{{ $rol }}" @selected(old('rol', $usuario->rol) === $rol)>{{ ucfirst($rol) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="activo">Estado de la Cuenta</label>
                    <select id="activo" name="activo" required>
                        <option value="1" @selected((string) old('activo', $usuario->activo ? '1' : '0') === '1')>Activa</option>
                        <option value="0" @selected((string) old('activo', $usuario->activo ? '1' : '0') === '0')>Desactivada</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="carrera">Carrera</label>
                    <input id="carrera" name="carrera" type="text" value="{{ old('carrera', $usuario->carrera) }}">
                </div>
                <div class="form-group">
                    <label for="nivel_formativo">Nivel Formativo</label>
                    <select id="nivel_formativo" name="nivel_formativo">
                        <option value="">No aplica / Sin especificar</option>
                        @foreach($niveles as $nivel)
                            <option value="{{ $nivel }}" @selected(old('nivel_formativo', $usuario->nivel_formativo) === $nivel)>{{ ucfirst($nivel) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Actualizar Perfil</button>
        </form>
    </div>
@endsection
