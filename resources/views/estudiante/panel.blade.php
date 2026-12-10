@extends('layouts.app')

@section('title', 'Panel del Estudiante — Prácticas IPSS')

@section('content')
    <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
        <div>
            <h1 style="margin-bottom:0.25rem;">Mis Postulaciones a Práctica Profesional</h1>
            <p class="muted" style="margin:0;">
                {{ auth()->user()->carrera ?? 'Estudiante IPSS' }}
                @if(auth()->user()->rut) — RUT {{ auth()->user()->rut }} @endif
            </p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="{{ route('estudiante.solicitudes.create') }}" class="btn btn-primary">+ Nueva Postulación</a>
            <a href="{{ route('estudiante.grupos.index') }}" class="btn btn-secondary">Grupos Clínica Tecnológica</a>
        </div>
    </div>

    @php $notificaciones = auth()->user()->unreadNotifications; @endphp
    @if($notificaciones->isNotEmpty())
        <div class="alert-info">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.5rem;">
                <strong>Notificaciones recientes ({{ $notificaciones->count() }})</strong>
                <form method="POST" action="{{ route('notificaciones.leer') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Marcar como leídas</button>
                </form>
            </div>
            <ul style="margin:0; padding-left:1.2rem;">
                @foreach($notificaciones as $notificacion)
                    <li>
                        {{ $notificacion->data['mensaje'] ?? 'Actualización en tu solicitud' }}
                        @if(!empty($notificacion->data['url']))
                            — <a href="{{ $notificacion->data['url'] }}">Ver solicitud</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse($solicitudes as $solicitud)
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                <h2 style="margin:0;">
                    #{{ $solicitud->id }} — {{ strtoupper(str_replace('_', ' ', $solicitud->modalidad)) }}
                    ({{ $solicitud->anio }} {{ $solicitud->trimestre }})
                </h2>
                @include('partials.estado-badge', ['estado' => $solicitud->estado])
            </div>

            <p class="muted">
                @if($solicitud->esClinicaTecnologica())
                    Clínica Tecnológica IPSS | Taller: <strong>Grupal (2-3 integrantes)</strong>
                @else
                    Empresa: <strong>{{ $solicitud->empresa_nombre }}</strong> | Taller: <strong>Individual</strong>
                @endif
            </p>

            @include('partials.barra-estado', ['solicitud' => $solicitud])

            @if($solicitud->observacion_actual)
                <div class="alert-error" style="margin-top:0.75rem;">
                    <strong>Observación:</strong> {{ $solicitud->observacion_actual }}
                </div>
            @endif

            @if($solicitud->esConvalidacion() && $solicitud->recordatorio_eva_enviado)
                <div class="alert-info" style="margin-top:0.75rem;">
                    Recordatorio activo: recuerda subir tu <strong>RTM final</strong> en EVA.
                </div>
            @endif

            <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:0.75rem;">
                <a href="{{ route('estudiante.solicitudes.show', $solicitud) }}" class="btn btn-primary btn-sm">
                    {{ $solicitud->estado === 'con_observaciones' ? 'Ver y Subsanar Observaciones' : 'Ver Detalle y Documentos' }}
                </a>

                @if($solicitud->esConvencional() && $solicitud->seguro_escolar_emitido)
                    @php
                        $seguro = $solicitud->documentos
                            ->where('tipo_documento', 'carta_seguro_escolar')
                            ->sortByDesc('version')
                            ->first();
                    @endphp
                    @if($seguro)
                        <a href="{{ route('documentos.descargar', $seguro) }}" class="btn btn-success btn-sm">
                            Descargar Seguro Escolar (PDF)
                        </a>
                    @endif
                @elseif($solicitud->estado === 'aprobada')
                    @php
                        $comprobante = $solicitud->documentos
                            ->where('tipo_documento', 'comprobante_inscripcion')
                            ->sortByDesc('version')
                            ->first();
                    @endphp
                    @if($comprobante)
                        <a href="{{ route('documentos.descargar', $comprobante) }}" class="btn btn-success btn-sm">
                            Descargar Comprobante (PDF)
                        </a>
                    @endif
                @endif

                @if($solicitud->esClinicaTecnologica() && !in_array($solicitud->estado, ['rechazada', 'anulada'], true))
                    <a href="{{ route('estudiante.grupos.index') }}" class="btn btn-secondary btn-sm">
                        Gestionar Grupo de Taller
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="card">
            <p class="muted" style="margin-bottom:1rem;">Aún no registras postulaciones de práctica profesional.</p>
            <a href="{{ route('estudiante.solicitudes.create') }}" class="btn btn-primary">Postular ahora</a>
        </div>
    @endforelse
@endsection
