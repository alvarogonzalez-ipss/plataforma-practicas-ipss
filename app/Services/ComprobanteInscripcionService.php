<?php

namespace App\Services;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use InvalidArgumentException;

class ComprobanteInscripcionService
{
    public function __construct(
        private readonly DocumentoPrivadoService $documentoPrivadoService
    ) {}

    /**
     * Genera y resguarda en almacenamiento privado el Comprobante Oficial de Inscripción
     * al aprobar solicitudes (especialmente Convalidación y Clínica Tecnológica).
     */
    public function emitirParaSolicitud(Solicitud $solicitud, User $autor): DocumentoSolicitud
    {
        if ($solicitud->estado !== Solicitud::ESTADO_APROBADA) {
            throw new InvalidArgumentException(
                'El Comprobante de Inscripción solo puede emitirse cuando la solicitud está aprobada.'
            );
        }

        $solicitud->loadMissing([
            'estudiante',
            'revisor',
            'supervisor',
            'membresiaGrupoTaller.grupoTaller.estudiantes',
        ]);

        $folio = sprintf('IPSS-COMP-%d-%s-%05d', $solicitud->anio, $solicitud->trimestre, $solicitud->id);
        $fechaEmision = ($solicitud->fecha_resolucion ?? now())->format('d/m/Y');

        $binarioPdf = Pdf::loadView('pdf.comprobante-inscripcion', [
            'solicitud' => $solicitud,
            'estudiante' => $solicitud->estudiante,
            'revisor' => $solicitud->revisor ?? $autor,
            'grupo' => $solicitud->membresiaGrupoTaller?->grupoTaller,
            'folio' => $folio,
            'fechaEmision' => $fechaEmision,
        ])->setPaper('letter', 'portrait')->output();

        return $this->documentoPrivadoService->almacenarContenidoPdf(
            $solicitud,
            $autor,
            DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION,
            "comprobante_inscripcion_solicitud_{$solicitud->id}.pdf",
            $binarioPdf
        );
    }
}
