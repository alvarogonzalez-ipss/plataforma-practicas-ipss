<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $correlativo = fake()->unique()->numberBetween(12000000, 24999999);

        return [
            'rut' => number_format($correlativo, 0, '', '.').'-'.fake()->randomElement(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'K']),
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@ipss.cl',
            'rol' => User::ROL_ESTUDIANTE,
            'carrera' => 'Ingeniería en Informática',
            'nivel_formativo' => User::NIVEL_INGENIERIA,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function estudiante(string $nivel = User::NIVEL_INGENIERIA, ?string $carrera = null): static
    {
        return $this->state(fn () => [
            'rol' => User::ROL_ESTUDIANTE,
            'nivel_formativo' => $nivel,
            'carrera' => $carrera ?? ($nivel === User::NIVEL_TECNICO
                ? 'Técnico en Programación y Análisis de Sistemas'
                : 'Ingeniería en Informática'),
        ]);
    }

    public function coordinador(): static
    {
        return $this->state(fn () => [
            'rol' => User::ROL_COORDINADOR,
            'carrera' => null,
            'nivel_formativo' => null,
        ]);
    }

    public function supervisor(): static
    {
        return $this->state(fn () => [
            'rol' => User::ROL_SUPERVISOR,
            'carrera' => null,
            'nivel_formativo' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'rol' => User::ROL_ADMIN,
            'carrera' => null,
            'nivel_formativo' => null,
        ]);
    }
}
