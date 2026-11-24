<?php

namespace App\Http\Requests\Estudiante;

use App\Models\GrupoTaller;
use Illuminate\Foundation\Http\FormRequest;

class StoreGrupoTallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', GrupoTaller::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'solicitud_id' => ['required', 'integer', 'exists:solicitudes,id'],
            'nombre_grupo' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }
}
