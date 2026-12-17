<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
        <h2 style="margin:0;">Solicitud #{{ $solicitud->id }} — {{ strtoupper(str_replace('_', ' ', $solicitud->modalidad)) }}</h2>
        @include('partials.estado-badge', ['estado' => $solicitud->estado])
    </div>
    <p class="muted">
        Período: <strong>{{ $solicitud->anio }} - {{ $solicitud->trimestre }}</strong> |
        Taller de Integración: <strong>{{ ucfirst($solicitud->modalidad_taller) }}</strong> |
        Horas requeridas: <strong>{{ $solicitud->horas_requeridas }} hrs</strong>
    </p>

    @include('partials.barra-estado', ['solicitud' => $solicitud])

    @if($solicitud->observacion_actual)
        <div class="alert-error" style="margin-top:0.75rem;">
            <strong>Motivo / Observación actual:</strong> {{ $solicitud->observacion_actual }}
        </div>
    @endif

    @if($solicitud->esConvalidacion() && $solicitud->recordatorio_eva_enviado)
        <div class="alert-info" style="margin-top:0.75rem;">
            <strong>Recordatorio EVA activo:</strong> Debes cargar tu <strong>RTM final</strong> en el aula virtual EVA según calendario institucional (no requiere Seguro Escolar).
        </div>
    @endif

    <div class="grid-2" style="margin-top:1rem;">
        <div>
            <h3>Antecedentes del Estudiante</h3>
            <p>
                <strong>Nombre:</strong> {{ $solicitud->estudiante->name }}<br>
                <strong>RUT:</strong> {{ $solicitud->estudiante->rut ?? 'No registrado' }}<br>
                <strong>Correo:</strong> {{ $solicitud->estudiante->email }}<br>
                <strong>Carrera:</strong> {{ $solicitud->estudiante->carrera ?? 'No registrada' }}
            </p>
        </div>
        <div>
            @if($solicitud->esClinicaTecnologica())
                <h3>Modalidad Clínica Tecnológica</h3>
                <p class="muted">No requiere empresa externa. Participa en Taller de Integración grupal (2 a 3 integrantes).</p>
                @if($solicitud->membresiaGrupoTaller?->grupoTaller)
                    @php $grupo = $solicitud->membresiaGrupoTaller->grupoTaller; @endphp
                    <p>
                        <strong>Grupo:</strong> {{ $grupo->nombre_grupo }} ({{ ucfirst(str_replace('_', ' ', $grupo->estado_grupo)) }})<br>
                        <strong>Integrantes:</strong> {{ $grupo->estudiantes->pluck('name')->join(', ') }}
                    </p>
                @else
                    <p class="muted">Aún no pertenece a un grupo de Taller.</p>
                @endif
            @else
                <h3>Centro de Práctica / Empresa</h3>
                <p>
                    <strong>Empresa:</strong> {{ $solicitud->empresa_nombre }} ({{ $solicitud->empresa_rut ?? 'Sin RUT' }})<br>
                    <strong>Supervisor Empresa:</strong> {{ $solicitud->supervisor_empresa_nombre ?? 'N/A' }}<br>
                    <strong>Contacto:</strong> {{ $solicitud->supervisor_empresa_email ?? 'N/A' }} {{ $solicitud->supervisor_empresa_telefono ? '— '.$solicitud->supervisor_empresa_telefono : '' }}<br>
                    @if($solicitud->esConvalidacion())
                        <strong>Experiencia acreditada:</strong> {{ $solicitud->meses_experiencia_declarados }} meses
                    @endif
                </p>
            @endif
        </div>
    </div>

    @if($solicitud->funciones_declaradas)
        <p><strong>Funciones declaradas:</strong> {{ $solicitud->funciones_declaradas }}</p>
    @endif
    <p class="muted">
        Supervisor Académico asignado: <strong>{{ $solicitud->supervisor?->name ?? 'Por asignar' }}</strong> |
        Revisado por: <strong>{{ $solicitud->revisor?->name ?? 'Pendiente' }}</strong>
    </p>
</div>

<div class="card">
    <h3>Documentos Privados (PDF)</h3>
    @if($solicitud->documentos->isEmpty())
        <p class="muted">No hay documentos cargados en esta solicitud.</p>
    @else
        <div class="table-responsive">
            <table class="table-mobile-cards">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Archivo</th>
                        <th>Versión</th>
                        <th>Peso</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($solicitud->documentos as $doc)
                        <tr>
                            <td data-label="Tipo">{{ str_replace('_', ' ', ucfirst($doc->tipo_documento)) }}</td>
                            <td data-label="Archivo"><div class="cell-content">{{ $doc->nombre_original }}</div></td>
                            <td data-label="Versión">v{{ $doc->version }}</td>
                            <td data-label="Peso">{{ $doc->peso_kb }} KB</td>
                            <td data-label="Acción" class="td-actions">
                                <div class="table-actions">
                                    <a href="{{ route('documentos.descargar', $doc) }}" class="btn btn-secondary btn-sm">Descargar PDF</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <h3>Historial y Trazabilidad de Estados</h3>
    <div class="table-responsive">
        <table class="table-mobile-cards">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Transición</th>
                    <th>Responsable</th>
                    <th>Motivo u observación</th>
                </tr>
            </thead>
            <tbody>
                @forelse($solicitud->historialEstados as $item)
                    <tr>
                        <td data-label="Fecha">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="Transición">
                            <div class="estado-transicion">
                                @if($item->estado_anterior)
                                    @include('partials.estado-badge', ['estado' => $item->estado_anterior])
                                    <span class="muted">➔</span>
                                @endif
                                @include('partials.estado-badge', ['estado' => $item->estado_nuevo])
                            </div>
                        </td>
                        <td data-label="Responsable"><div class="cell-content">{{ $item->usuario?->name ?? '—' }}</div></td>
                        <td data-label="Motivo u observación"><div class="cell-content">{{ $item->motivo_u_observacion ?? '—' }}</div></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted" data-empty="true">Aún no hay transiciones registradas en el historial.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
