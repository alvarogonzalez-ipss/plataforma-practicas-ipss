<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Rules\RutChileno;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('usuario');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('usuario');
        $esMismoAdmin = $this->user()?->id === $target->id;

        return [
            'rut' => ['nullable', 'string', 'max:15', new RutChileno, Rule::unique('users', 'rut')->ignore($target->id)],
            'name' => ['required', 'string', 'max:255'],
            'rol' => [
                'required',
                Rule::in(User::ROLES),
                function (string $attribute, mixed $value, Closure $fail) use ($esMismoAdmin): void {
                    if ($esMismoAdmin && $value !== User::ROL_ADMIN) {
                        $fail('No puedes cambiar tu propio rol de administrador.');
                    }
                },
            ],
            'carrera' => ['nullable', 'string', 'max:120'],
            'nivel_formativo' => ['nullable', Rule::in(User::NIVELES_FORMATIVOS)],
            'activo' => [
                'required',
                'boolean',
                function (string $attribute, mixed $value, Closure $fail) use ($esMismoAdmin): void {
                    if ($esMismoAdmin && ! (bool) $value) {
                        $fail('No puedes desactivar tu propia cuenta mientras estás autenticado.');
                    }
                },
            ],
        ];
    }
}
