@php
    $etiquetas = [
        'enviada' => 'Enviada',
        'en_revision' => 'En revisión',
        'con_observaciones' => 'Con observaciones',
        'rechazada' => 'Rechazada',
        'aprobada' => 'Aprobada',
        'anulada' => 'Anulada',
    ];
@endphp
<span class="badge badge-{{ $estado }}">{{ $etiquetas[$estado] ?? $estado }}</span>
