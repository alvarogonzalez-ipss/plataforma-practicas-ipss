<?php

namespace App\Http\Controllers;

use App\Models\DocumentoSolicitud;
use App\Services\DocumentoPrivadoService;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoSolicitudController extends Controller
{
    public function descargar(
        DocumentoSolicitud $documento,
        DocumentoPrivadoService $documentoPrivadoService
    ): StreamedResponse {
        Gate::authorize('view', $documento);

        try {
            return $documentoPrivadoService->descargar($documento);
        } catch (RuntimeException) {
            abort(404, 'El archivo solicitado no se encuentra disponible en el almacenamiento privado.');
        }
    }
}
