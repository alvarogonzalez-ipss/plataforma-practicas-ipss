<?php

namespace App\Services;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use InvalidArgumentException;

class SeguroEscolarService
{
    public function __construct(
        private readonly DocumentoPrivadoService $documentoPrivadoService
    ) {}

    /**
     * Genera y almacena en disco privado la Carta de Presentación (Seguro Escolar)
     * únicamente para solicitudes convencionales en estado aprobada.
     */
    public function emitirParaSolicitud(Solicitud $solicitud, User $autor): DocumentoSolicitud
    {
        if (! $solicitud->esConvencional()) {
            throw new InvalidArgumentException(
                'El Seguro Escolar solo aplica a solicitudes en modalidad Convencional.'
            );
        }

        if ($solicitud->estado !== Solicitud::ESTADO_APROBADA) {
            throw new InvalidArgumentException(
                'La Carta de Seguro Escolar solo puede emitirse cuando la solicitud está aprobada.'
            );
        }

        $solicitud->loadMissing(['estudiante', 'revisor', 'supervisor']);

        $folio = sprintf('IPSS-SEG-%d-%s-%05d', $solicitud->anio, $solicitud->trimestre, $solicitud->id);
        $fechaEmision = ($solicitud->fecha_resolucion ?? now())->format('d/m/Y');

        $binarioPdf = Pdf::loadView('pdf.seguro-escolar', [
            'solicitud' => $solicitud,
            'estudiante' => $solicitud->estudiante,
            'revisor' => $solicitud->revisor ?? $autor,
            'folio' => $folio,
            'fechaEmision' => $fechaEmision,
        ])->setPaper('letter', 'portrait')->output();

        $documento = $this->documentoPrivadoService->almacenarContenidoPdf(
            $solicitud,
            $autor,
            DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR,
            "carta_seguro_escolar_solicitud_{$solicitud->id}.pdf",
            $binarioPdf
        );

        $solicitud->seguro_escolar_emitido = true;
        $solicitud->save();

        return $documento;
    }
}
