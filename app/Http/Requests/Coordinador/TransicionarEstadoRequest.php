<?php

namespace App\Http\Requests\Coordinador;

use App\Models\Solicitud;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransicionarEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Solicitud|null $solicitud */
        $solicitud = $this->route('solicitud');

        return $solicitud !== null && ($this->user()?->can('revisar', $solicitud) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $estadoNuevo = (string) $this->input('estado_nuevo');

        return [
            'estado_nuevo' => [
                'required',
                Rule::in([
                    Solicitud::ESTADO_EN_REVISION,
                    Solicitud::ESTADO_CON_OBSERVACIONES,
                    Solicitud::ESTADO_RECHAZADA,
                    Solicitud::ESTADO_APROBADA,
                    Solicitud::ESTADO_ANULADA,
                ]),
            ],
            'motivo_u_observacion' => [
                Rule::requiredIf(fn () => Solicitud::requiereMotivo($estadoNuevo)),
                'nullable',
                'string',
                'max:2000',
            ],
            'supervisor_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo_u_observacion.required' => 'Debes ingresar un motivo u observación obligatorio al observar o rechazar una solicitud.',
        ];
    }
}
