<?php

namespace App\Http\Requests\Estudiante;

use App\Http\Requests\Concerns\ExtraeArchivosPdf;
use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Rules\RutChileno;
use Illuminate\Foundation\Http\FormRequest;

class SubsanarSolicitudRequest extends FormRequest
{
    use ExtraeArchivosPdf;

    public function authorize(): bool
    {
        /** @var Solicitud|null $solicitud */
        $solicitud = $this->route('solicitud');

        return $solicitud !== null && ($this->user()?->can('subsanar', $solicitud) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $reglaPdf = ['nullable', 'file', 'mimetypes:application/pdf', 'max:'.DocumentoSolicitud::MAX_PESO_KB];

        return [
            'empresa_nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'empresa_rut' => ['nullable', 'string', 'max:20', new RutChileno],
            'supervisor_empresa_nombre' => ['nullable', 'string', 'max:120'],
            'supervisor_empresa_email' => ['nullable', 'email', 'max:120'],
            'supervisor_empresa_telefono' => ['nullable', 'string', 'max:30'],
            'funciones_declaradas' => ['nullable', 'string', 'max:3000'],
            'meses_experiencia_declarados' => ['nullable', 'integer', 'min:'.Solicitud::MESES_MINIMOS_CONVALIDACION, 'max:600'],
            'comentario' => ['nullable', 'string', 'max:1000'],
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => $reglaPdf,
            DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD => $reglaPdf,
            DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES => $reglaPdf,
            DocumentoSolicitud::TIPO_RTM_INICIAL => $reglaPdf,
            DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION => $reglaPdf,
        ];
    }
}
