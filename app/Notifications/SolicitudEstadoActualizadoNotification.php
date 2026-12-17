<?php

namespace App\Notifications;

use App\Models\Solicitud;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SolicitudEstadoActualizadoNotification extends Notification
{
    public function __construct(
        public readonly Solicitud $solicitud,
        public readonly ?string $estadoAnterior,
        public readonly string $estadoNuevo,
        public readonly ?string $motivo = null
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $etiqueta = $this->etiquetaEstado($this->estadoNuevo);
        $modalidad = match ($this->solicitud->modalidad) {
            Solicitud::MODALIDAD_CONVENCIONAL => 'Práctica Profesional Convencional',
            Solicitud::MODALIDAD_CONVALIDACION => 'Convalidación Laboral',
            Solicitud::MODALIDAD_CLINICA => 'Clínica Tecnológica',
            default => strtoupper(str_replace('_', ' ', $this->solicitud->modalidad)),
        };

        return (new MailMessage)
            ->subject("[Prácticas IPSS] Solicitud #{$this->solicitud->id} — {$etiqueta}")
            ->view('emails.solicitud-estado-actualizado', [
                'destinatario' => $notifiable,
                'solicitud' => $this->solicitud,
                'estadoAnterior' => $this->estadoAnterior,
                'estadoNuevo' => $this->estadoNuevo,
                'etiquetaEstado' => $etiqueta,
                'modalidadLegible' => $modalidad,
                'motivo' => $this->motivo,
                'urlSolicitud' => route('estudiante.solicitudes.show', $this->solicitud),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $etiqueta = $this->etiquetaEstado($this->estadoNuevo);
        $mensaje = "Solicitud #{$this->solicitud->id} pasó a estado {$etiqueta}.";

        if ($this->motivo !== null && trim($this->motivo) !== '') {
            $mensaje .= " Detalle: {$this->motivo}";
        }

        if ($this->estadoNuevo === Solicitud::ESTADO_APROBADA && $this->solicitud->esConvalidacion()) {
            $mensaje .= ' Recordatorio EVA activo para entrega de RTM Final.';
        }

        return [
            'solicitud_id' => $this->solicitud->id,
            'modalidad' => $this->solicitud->modalidad,
            'estado_anterior' => $this->estadoAnterior,
            'estado_nuevo' => $this->estadoNuevo,
            'motivo' => $this->motivo,
            'mensaje' => $mensaje,
            'url' => route('estudiante.solicitudes.show', $this->solicitud),
        ];
    }

    private function etiquetaEstado(string $estado): string
    {
        return Solicitud::etiquetaEstado($estado);
    }
}
