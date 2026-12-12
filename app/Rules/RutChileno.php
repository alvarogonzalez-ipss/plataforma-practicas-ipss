<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RutChileno implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::esValido($value)) {
            $fail('El :attribute debe ser un RUT chileno válido (ej. 12.345.678-5).');
        }
    }

    public static function esValido(string $rut): bool
    {
        $limpio = strtoupper(trim($rut));

        if (! preg_match('/^\d{1,2}(?:\.?\d{3}){2}-[\dK]$/', $limpio) && ! preg_match('/^\d{7,8}-[\dK]$/', $limpio)) {
            return false;
        }

        $sinPuntos = str_replace('.', '', $limpio);
        [$cuerpo, $dvIngresado] = explode('-', $sinPuntos, 2);

        if ((int) $cuerpo < 1000000) {
            return false;
        }

        return self::calcularDigitoVerificador((int) $cuerpo) === $dvIngresado;
    }

    public static function calcularDigitoVerificador(int $cuerpo): string
    {
        $digitos = array_reverse(str_split((string) $cuerpo));
        $suma = 0;
        $multiplicador = 2;

        foreach ($digitos as $digito) {
            $suma += ((int) $digito) * $multiplicador;
            $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }

    public static function formatear(int $cuerpo): string
    {
        return number_format($cuerpo, 0, '', '.').'-'.self::calcularDigitoVerificador($cuerpo);
    }
}
