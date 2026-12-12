<?php

namespace App\Http\Requests\Concerns;

use App\Models\DocumentoSolicitud;
use Illuminate\Http\UploadedFile;

trait ExtraeArchivosPdf
{
    /**
     * Extrae únicamente los archivos PDF recibidos indexados por tipo_documento.
     *
     * @return array<string, UploadedFile>
     */
    public function archivosAdjuntos(): array
    {
        $archivos = [];

        foreach (DocumentoSolicitud::TIPOS_DOCUMENTO as $tipo) {
            if ($this->hasFile($tipo)) {
                $archivos[$tipo] = $this->file($tipo);
            }
        }

        return $archivos;
    }
}
