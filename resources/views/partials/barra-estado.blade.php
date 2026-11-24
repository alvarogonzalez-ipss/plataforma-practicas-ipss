@php
    $estado = $solicitud->estado;
    $paso1 = 'done';
    $paso2 = match ($estado) {
        'enviada' => 'active',
        'en_revision', 'con_observaciones', 'rechazada', 'aprobada' => 'done',
        default => '',
    };
    $paso3 = match ($estado) {
        'en_revision' => 'active',
        'con_observaciones' => 'warn',
        'rechazada' => 'fail',
        'aprobada' => 'done',
        default => '',
    };
    $paso4 = match ($estado) {
        'aprobada' => 'done',
        'rechazada', 'anulada' => 'fail',
        default => '',
    };
@endphp
<div class="timeline-steps" aria-label="Seguimiento de estado">
    <div class="timeline-step {{ $paso1 }}">1. Enviada</div>
    <div class="timeline-step {{ $paso2 }}">2. En revisión</div>
    <div class="timeline-step {{ $paso3 }}">
        @if($estado === 'con_observaciones')
            3. Con observaciones
        @elseif($estado === 'rechazada')
            3. Rechazada
        @else
            3. Evaluación
        @endif
    </div>
    <div class="timeline-step {{ $paso4 }}">
        @if($estado === 'anulada')
            4. Anulada
        @elseif($estado === 'rechazada')
            4. Cerrada
        @else
            4. Aprobada
        @endif
    </div>
</div>
