@extends('layouts.app')

@section('title', "Solicitud #{$solicitud->id} — IPSS")

@section('content')
    <div style="margin-bottom:1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
        <a href="{{ route('estudiante.panel') }}" class="btn btn-secondary btn-sm">&larr; Volver a Mis Solicitudes</a>
        @can('anular', $solicitud)
            <form method="POST" action="{{ route('estudiante.solicitudes.anular', $solicitud) }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Confirmas anular esta solicitud?');">
                    Anular Solicitud
                </button>
            </form>
        @endcan
    </div>

    @include('partials.detalle-solicitud-info', ['solicitud' => $solicitud])

    @can('subsanar', $solicitud)
        <div class="card">
            <h3>Subsanar Observaciones y Reenviar</h3>
            <p class="muted">Corrige los antecedentes requeridos o adjunta una nueva versión en PDF de tus documentos.</p>

            <form method="POST" action="{{ route('estudiante.solicitudes.subsanar', $solicitud) }}" enctype="multipart/form-data">
                @csrf

                @if(!$solicitud->esClinicaTecnologica())
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="empresa_nombre">Empresa</label>
                            <input id="empresa_nombre" name="empresa_nombre" type="text" value="{{ old('empresa_nombre', $solicitud->empresa_nombre) }}">
                        </div>
                        <div class="form-group">
                            <label for="empresa_rut">RUT Empresa</label>
                            <input id="empresa_rut" name="empresa_rut" type="text" value="{{ old('empresa_rut', $solicitud->empresa_rut) }}">
                        </div>
                        <div class="form-group">
                            <label for="supervisor_empresa_nombre">Supervisor Empresa</label>
                            <input id="supervisor_empresa_nombre" name="supervisor_empresa_nombre" type="text" value="{{ old('supervisor_empresa_nombre', $solicitud->supervisor_empresa_nombre) }}">
                        </div>
                        <div class="form-group">
                            <label for="supervisor_empresa_email">Email Supervisor Empresa</label>
                            <input id="supervisor_empresa_email" name="supervisor_empresa_email" type="email" value="{{ old('supervisor_empresa_email', $solicitud->supervisor_empresa_email) }}">
                        </div>
                    </div>
                @endif

                <div class="form-group">
                    <label for="funciones_declaradas">Funciones Declaradas</label>
                    <textarea id="funciones_declaradas" name="funciones_declaradas" rows="2">{{ old('funciones_declaradas', $solicitud->funciones_declaradas) }}</textarea>
                </div>

                @if($solicitud->esConvencional())
                    <div class="form-group">
                        <label for="ficha_inscripcion_firmada">Nueva versión Ficha de Inscripción Firmada (PDF)</label>
                        <input id="ficha_inscripcion_firmada" name="ficha_inscripcion_firmada" type="file" accept="application/pdf">
                    </div>
                @elseif($solicitud->esConvalidacion())
                    <div class="form-group">
                        <label for="meses_experiencia_declarados">Meses de experiencia acreditados</label>
                        <input id="meses_experiencia_declarados" name="meses_experiencia_declarados" type="number" min="12" value="{{ old('meses_experiencia_declarados', $solicitud->meses_experiencia_declarados) }}">
                    </div>
                    <div class="form-group">
                        <label for="certificado_cotizaciones_12m">Nueva versión Certificado Cotizaciones (PDF)</label>
                        <input id="certificado_cotizaciones_12m" name="certificado_cotizaciones_12m" type="file" accept="application/pdf">
                    </div>
                    <div class="form-group">
                        <label for="rtm_inicial">Nueva versión RTM Inicial (PDF)</label>
                        <input id="rtm_inicial" name="rtm_inicial" type="file" accept="application/pdf">
                    </div>
                @else
                    <div class="form-group">
                        <label for="comprobante_inscripcion">Nueva versión Comprobante Inscripción (PDF)</label>
                        <input id="comprobante_inscripcion" name="comprobante_inscripcion" type="file" accept="application/pdf">
                    </div>
                @endif

                <div class="form-group">
                    <label for="comentario">Comentario de subsanación</label>
                    <input id="comentario" name="comentario" type="text" value="{{ old('comentario') }}" placeholder="Ej: Se adjunta ficha corregida con firma del supervisor">
                </div>

                <button type="submit" class="btn btn-primary">Reenviar a Revisión</button>
            </form>
        </div>
    @endcan
@endsection
