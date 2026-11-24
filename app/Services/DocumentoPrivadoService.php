<?php

namespace App\Services;

use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoPrivadoService
{
    public const MAX_BYTES = DocumentoSolicitud::MAX_PESO_KB * 1024;

    /**
     * Almacena un PDF subido por formulario en el disco privado (storage/app/private)
     * incrementando automáticamente su número de versión.
     */
    public function almacenarArchivoSubido(
        Solicitud $solicitud,
        User $autor,
        string $tipoDocumento,
        UploadedFile $archivo
    ): DocumentoSolicitud {
        $this->validarTipoDocumento($tipoDocumento);

        if (! $archivo->isValid()) {
            throw new InvalidArgumentException('El archivo PDF recibido es inválido o está corrupto.');
        }

        $mime = $archivo->getMimeType() ?? $archivo->getClientMimeType();
        if ($mime !== DocumentoSolicitud::MIME_PDF) {
            throw new InvalidArgumentException('Solo se permiten documentos en formato PDF (application/pdf).');
        }

        $bytes = (int) $archivo->getSize();
        if ($bytes <= 0 || $bytes > self::MAX_BYTES) {
            throw new InvalidArgumentException('El documento PDF debe pesar entre 1 byte y 10 MB.');
        }

        $version = $this->siguienteVersion($solicitud, $tipoDocumento);
        $directorio = $this->directorioPrivadoSolicitud($solicitud);
        $nombreArchivo = sprintf('%s_v%d_%s.pdf', $tipoDocumento, $version, Str::uuid());

        $rutaGuardada = Storage::disk(DocumentoSolicitud::DISCO_PRIVADO)
            ->putFileAs($directorio, $archivo, $nombreArchivo);

        if ($rutaGuardada === false) {
            throw new RuntimeException('No fue posible guardar el documento en el almacenamiento privado.');
        }

        return DocumentoSolicitud::create([
            'solicitud_id' => $solicitud->id,
            'subido_por' => $autor->id,
            'tipo_documento' => $tipoDocumento,
            'nombre_original' => $this->sanitizarNombreOriginal($archivo->getClientOriginalName(), $tipoDocumento),
            'ruta_privada' => $rutaGuardada,
            'mime_type' => DocumentoSolicitud::MIME_PDF,
            'peso_kb' => max(1, (int) ceil($bytes / 1024)),
            'version' => $version,
        ]);
    }

    /**
     * Almacena contenido binario PDF generado internamente (ej. Carta de Seguro Escolar)
     * en el disco privado (storage/app/private).
     */
    public function almacenarContenidoPdf(
        Solicitud $solicitud,
        User $autor,
        string $tipoDocumento,
        string $nombreOriginal,
        string $contenidoBinario
    ): DocumentoSolicitud {
        $this->validarTipoDocumento($tipoDocumento);

        if (! str_starts_with($contenidoBinario, '%PDF-')) {
            throw new InvalidArgumentException('El contenido generado no corresponde a un documento PDF válido.');
        }

        $bytes = strlen($contenidoBinario);
        if ($bytes > self::MAX_BYTES) {
            throw new InvalidArgumentException('El documento PDF generado excede el límite permitido de 10 MB.');
        }

        $version = $this->siguienteVersion($solicitud, $tipoDocumento);
        $rutaPrivada = sprintf(
            '%s/%s_v%d_%s.pdf',
            $this->directorioPrivadoSolicitud($solicitud),
            $tipoDocumento,
            $version,
            Str::uuid()
        );

        $guardado = Storage::disk(DocumentoSolicitud::DISCO_PRIVADO)->put($rutaPrivada, $contenidoBinario);

        if (! $guardado) {
            throw new RuntimeException('No fue posible escribir el PDF generado en el almacenamiento privado.');
        }

        return DocumentoSolicitud::create([
            'solicitud_id' => $solicitud->id,
            'subido_por' => $autor->id,
            'tipo_documento' => $tipoDocumento,
            'nombre_original' => $this->sanitizarNombreOriginal($nombreOriginal, $tipoDocumento),
            'ruta_privada' => $rutaPrivada,
            'mime_type' => DocumentoSolicitud::MIME_PDF,
            'peso_kb' => max(1, (int) ceil($bytes / 1024)),
            'version' => $version,
        ]);
    }

    /**
     * Sirve el PDF desde el almacenamiento privado mediante StreamedResponse autenticado.
     */
    public function descargar(DocumentoSolicitud $documento, bool $enLinea = false): StreamedResponse
    {
        if (! $documento->existeEnDiscoPrivado()) {
            throw new RuntimeException("El archivo '{$documento->nombre_original}' no existe en el almacenamiento privado.");
        }

        $headers = [
            'Content-Type' => DocumentoSolicitud::MIME_PDF,
            'X-Content-Type-Options' => 'nosniff',
        ];

        $disk = Storage::disk(DocumentoSolicitud::DISCO_PRIVADO);

        return $enLinea
            ? $disk->response($documento->ruta_privada, $documento->nombre_original, $headers)
            : $disk->download($documento->ruta_privada, $documento->nombre_original, $headers);
    }

    public function obtenerContenido(DocumentoSolicitud $documento): string
    {
        if (! $documento->existeEnDiscoPrivado()) {
            throw new RuntimeException("El archivo '{$documento->nombre_original}' no existe en el almacenamiento privado.");
        }

        return (string) Storage::disk(DocumentoSolicitud::DISCO_PRIVADO)->get($documento->ruta_privada);
    }

    private function validarTipoDocumento(string $tipoDocumento): void
    {
        if (! in_array($tipoDocumento, DocumentoSolicitud::TIPOS_DOCUMENTO, true)) {
            throw new InvalidArgumentException("El tipo de documento '{$tipoDocumento}' no es válido.");
        }
    }

    private function siguienteVersion(Solicitud $solicitud, string $tipoDocumento): int
    {
        $maxima = (int) DocumentoSolicitud::where('solicitud_id', $solicitud->id)
            ->where('tipo_documento', $tipoDocumento)
            ->max('version');

        return $maxima + 1;
    }

    private function directorioPrivadoSolicitud(Solicitud $solicitud): string
    {
        return sprintf('solicitudes/%d/%s/solicitud_%d', $solicitud->anio, $solicitud->trimestre, $solicitud->id);
    }

    private function sanitizarNombreOriginal(string $nombreOriginal, string $tipoDocumento): string
    {
        $base = basename(str_replace('\\', '/', trim($nombreOriginal)));

        if ($base === '' || $base === '.' || $base === '..') {
            return "{$tipoDocumento}.pdf";
        }

        return Str::limit($base, 250, '');
    }
}
