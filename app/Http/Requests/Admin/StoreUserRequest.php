<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Rules\RutChileno;
use App\Services\AutenticacionInstitucionalService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(AutenticacionInstitucionalService $authService): array
    {
        return [
            'rut' => ['nullable', 'string', 'max:15', new RutChileno, 'unique:users,rut'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                function (string $attribute, mixed $value, Closure $fail) use ($authService): void {
                    if (! $authService->correoEsInstitucional((string) $value)) {
                        $fail('El correo debe pertenecer al dominio institucional @ipss.cl.');
                    }
                },
            ],
            'rol' => ['required', Rule::in(User::ROLES)],
            'carrera' => ['nullable', 'string', 'max:120'],
            'nivel_formativo' => ['nullable', Rule::in(User::NIVELES_FORMATIVOS)],
            'activo' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }
}
