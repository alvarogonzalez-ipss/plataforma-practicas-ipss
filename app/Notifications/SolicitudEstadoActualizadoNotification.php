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
        $modalidad = strtoupper(str_replace('_', ' ', $this->solicitud->modalidad));

        $mail = (new MailMessage)
            ->subject("[Prácticas IPSS] Solicitud #{$this->solicitud->id} — {$etiqueta}")
            ->greeting("Hola {$notifiable->name},")
            ->line("Tu solicitud de práctica profesional #{$this->solicitud->id} ({$modalidad} — {$this->solicitud->anio} {$this->solicitud->trimestre}) cambió al estado: {$etiqueta}.");

        if ($this->motivo !== null && trim($this->motivo) !== '') {
            $mail->line("Motivo u observación: {$this->motivo}");
        }

        if ($this->estadoNuevo === Solicitud::ESTADO_APROBADA) {
            if ($this->solicitud->esConvencional()) {
                $mail->line('Tu Carta de Presentación (Seguro Escolar) ya está emitida en formato PDF dentro de tu panel.');
            } elseif ($this->solicitud->esConvalidacion()) {
                $mail->line('Recordatorio EVA: debes entregar tu informe RTM Final en el aula virtual EVA según el calendario académico.');
            } else {
                $mail->line('Tu Comprobante de Inscripción ya se encuentra disponible en tu panel. Recuerda mantener tu equipo de Taller entre 2 y 3 integrantes.');
            }
        }

        return $mail
            ->action('Ver detalle de solicitud', route('estudiante.solicitudes.show', $this->solicitud))
            ->line('Plataforma de Gestión de Prácticas y Titulación — IPSS.');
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
        return match ($estado) {
            Solicitud::ESTADO_ENVIADA => 'Enviada',
            Solicitud::ESTADO_EN_REVISION => 'En revisión',
            Solicitud::ESTADO_CON_OBSERVACIONES => 'Con observaciones',
            Solicitud::ESTADO_RECHAZADA => 'Rechazada',
            Solicitud::ESTADO_APROBADA => 'Aprobada',
            Solicitud::ESTADO_ANULADA => 'Anulada',
            default => $estado,
        };
    }
}
