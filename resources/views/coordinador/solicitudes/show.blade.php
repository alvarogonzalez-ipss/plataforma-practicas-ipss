@extends('layouts.app')

@section('title', "Revisar Solicitud #{$solicitud->id} — Coordinación IPSS")

@section('content')
    <div style="margin-bottom:1rem;">
        <a href="{{ route('coordinador.panel') }}" class="btn btn-secondary btn-sm">&larr; Volver a Bandeja de Coordinación</a>
    </div>

    @include('partials.detalle-solicitud-info', ['solicitud' => $solicitud])

    @if($transicionesDisponibles !== [])
        <div class="card">
            <h3>Resolución y Cambio de Estado</h3>
            <p class="muted">
                Al aprobar una práctica <strong>Convencional</strong> se emitirá automáticamente el PDF del Seguro Escolar.
                Al observar o rechazar es obligatorio registrar el motivo.
            </p>

            <form method="POST" action="{{ route('coordinador.solicitudes.transicionar', $solicitud) }}">
                @csrf

                <div class="grid-2">
                    <div class="form-group">
                        <label for="estado_nuevo">Nuevo Estado</label>
                        <select id="estado_nuevo" name="estado_nuevo" required>
                            @foreach($transicionesDisponibles as $estadoPosible)
                                <option value="{{ $estadoPosible }}" @selected(old('estado_nuevo') === $estadoPosible)>
                                    {{ \App\Models\Solicitud::etiquetaEstado($estadoPosible) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="supervisor_id">Supervisor Académico Asignado (Opcional)</label>
                        <select id="supervisor_id" name="supervisor_id">
                            <option value="">Mantener / Sin asignar</option>
                            @foreach($supervisores as $sup)
                                <option value="{{ $sup->id }}" @selected((int) old('supervisor_id', $solicitud->supervisor_id) === $sup->id)>
                                    {{ $sup->name }} ({{ $sup->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="motivo_u_observacion">Motivo u Observación (Obligatorio en Con Observaciones / Rechazada)</label>
                    <textarea id="motivo_u_observacion" name="motivo_u_observacion" rows="3" placeholder="Detalle de revisión, observaciones para el estudiante o motivo de rechazo...">{{ old('motivo_u_observacion') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Guardar Resolución</button>
            </form>
        </div>
    @else
        <div class="card">
            <p class="muted" style="margin:0;">Esta solicitud se encuentra en un estado terminal ({{ \App\Models\Solicitud::etiquetaEstado($solicitud->estado) }}) y no admite nuevas transiciones.</p>
        </div>
    @endif
@endsection
