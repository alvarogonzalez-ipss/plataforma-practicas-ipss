@extends('layouts.app')

@section('title', 'Registrar Usuario Institucional — Admin IPSS')

@section('content')
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h1 style="margin:0;">Registrar Usuario Institucional</h1>
            <a href="{{ route('admin.usuarios.index') }}" class="btn btn-secondary btn-sm">Volver al listado</a>
        </div>
        <p class="muted">
            Permite pre-registrar cuentas `@ipss.cl` con su rol asignado antes de su primer inicio de sesión vía Microsoft 365.
        </p>

        <form method="POST" action="{{ route('admin.usuarios.store') }}">
            @csrf

            <div class="grid-2">
                <div class="form-group">
                    <label for="name">Nombre Completo</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required>
                </div>
                <div class="form-group">
                    <label for="email">Correo Institucional (@ipss.cl)</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nombre.apellido@ipss.cl">
                </div>
                <div class="form-group">
                    <label for="rut">RUT (Opcional)</label>
                    <input id="rut" name="rut" type="text" value="{{ old('rut') }}" placeholder="16.345.678-5">
                </div>
                <div class="form-group">
                    <label for="rol">Rol Institucional</label>
                    <select id="rol" name="rol" required>
                        @foreach($roles as $rol)
                            <option value="{{ $rol }}" @selected(old('rol', 'estudiante') === $rol)>{{ ucfirst($rol) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="carrera">Carrera (si es Estudiante)</label>
                    <input id="carrera" name="carrera" type="text" value="{{ old('carrera') }}" placeholder="Ingeniería en Informática">
                </div>
                <div class="form-group">
                    <label for="nivel_formativo">Nivel Formativo</label>
                    <select id="nivel_formativo" name="nivel_formativo">
                        <option value="">No aplica / Sin especificar</option>
                        @foreach($niveles as $nivel)
                            <option value="{{ $nivel }}" @selected(old('nivel_formativo') === $nivel)>{{ ucfirst($nivel) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Contraseña local (opcional, solo para pruebas sin SSO MS365)</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary">Guardar Usuario</button>
        </form>
    </div>
@endsection
