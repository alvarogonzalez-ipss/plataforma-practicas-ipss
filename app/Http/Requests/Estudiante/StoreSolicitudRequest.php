<?php

namespace App\Http\Requests\Estudiante;

use App\Http\Requests\Concerns\ExtraeArchivosPdf;
use App\Models\DocumentoSolicitud;
use App\Models\Solicitud;
use App\Rules\RutChileno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSolicitudRequest extends FormRequest
{
    use ExtraeArchivosPdf;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Solicitud::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $modalidad = (string) $this->input('modalidad');
        $reglaPdf = ['file', 'mimetypes:application/pdf', 'max:'.DocumentoSolicitud::MAX_PESO_KB];

        $reglas = [
            'anio' => ['required', 'integer', 'min:2024', 'max:2035'],
            'trimestre' => ['required', Rule::in(Solicitud::TRIMESTRES)],
            'modalidad' => ['required', Rule::in(Solicitud::MODALIDADES)],
            'funciones_declaradas' => ['nullable', 'string', 'max:3000'],
        ];

        if ($modalidad === Solicitud::MODALIDAD_CONVENCIONAL) {
            $reglas = array_merge($reglas, [
                'empresa_nombre' => ['required', 'string', 'max:150'],
                'empresa_rut' => ['required', 'string', 'max:20', new RutChileno],
                'supervisor_empresa_nombre' => ['required', 'string', 'max:120'],
                'supervisor_empresa_email' => ['required', 'email', 'max:120'],
                'supervisor_empresa_telefono' => ['nullable', 'string', 'max:30'],
                DocumentoSolicitud::TIPO_FICHA_FIRMADA => array_merge(['required'], $reglaPdf),
            ]);
        } elseif ($modalidad === Solicitud::MODALIDAD_CONVALIDACION) {
            $reglas = array_merge($reglas, [
                'empresa_nombre' => ['required', 'string', 'max:150'],
                'empresa_rut' => ['nullable', 'string', 'max:20', new RutChileno],
                'supervisor_empresa_nombre' => ['nullable', 'string', 'max:120'],
                'supervisor_empresa_email' => ['nullable', 'email', 'max:120'],
                'supervisor_empresa_telefono' => ['nullable', 'string', 'max:30'],
                'meses_experiencia_declarados' => [
                    'required',
                    'integer',
                    'min:'.Solicitud::MESES_MINIMOS_CONVALIDACION,
                    'max:600',
                ],
                DocumentoSolicitud::TIPO_RTM_INICIAL => array_merge(['required'], $reglaPdf),
                DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD => array_merge(
                    ['required_without:'.DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES, 'nullable'],
                    $reglaPdf
                ),
                DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES => array_merge(
                    ['required_without:'.DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD, 'nullable'],
                    $reglaPdf
                ),
            ]);
        } else {
            $reglas[DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION] = array_merge(['nullable'], $reglaPdf);
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'meses_experiencia_declarados.min' => 'La convalidación exige acreditar un mínimo de 12 meses de experiencia laboral.',
            'ficha_inscripcion_firmada.required' => 'Debes adjuntar la Ficha de Inscripción firmada en formato PDF.',
            'rtm_inicial.required' => 'Debes adjuntar el documento RTM inicial en formato PDF.',
            'certificado_antiguedad_laboral.required_without' => 'Debes adjuntar certificado de antigüedad laboral o certificado de cotizaciones (mín. 12 meses).',
            'certificado_cotizaciones_12m.required_without' => 'Debes adjuntar certificado de cotizaciones o certificado de antigüedad laboral (mín. 12 meses).',
        ];
    }
}
