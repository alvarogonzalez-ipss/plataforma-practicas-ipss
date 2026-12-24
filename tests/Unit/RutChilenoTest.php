<?php

namespace Tests\Unit;

use App\Rules\RutChileno;
use PHPUnit\Framework\TestCase;

class RutChilenoTest extends TestCase
{
    public function test_calcula_digito_verificador_modulo_11_incluyendo_cero_y_k(): void
    {
        $this->assertSame('5', RutChileno::calcularDigitoVerificador(12345678));
        $this->assertSame('8', RutChileno::calcularDigitoVerificador(76111222));
        $this->assertSame('K', RutChileno::calcularDigitoVerificador(11111112));
        $this->assertSame('0', RutChileno::calcularDigitoVerificador(11111117));
    }

    public function test_valida_formatos_rut_con_y_sin_puntos_y_rechaza_invalidos(): void
    {
        $this->assertTrue(RutChileno::esValido('12.345.678-5'));
        $this->assertTrue(RutChileno::esValido('12345678-5'));
        $this->assertTrue(RutChileno::esValido('11.111.112-k'));
        $this->assertTrue(RutChileno::esValido('11.111.117-0'));
        $this->assertTrue(RutChileno::esValido(' 76.111.222-8 '));

        $this->assertFalse(RutChileno::esValido('12.345.678-9'));
        $this->assertFalse(RutChileno::esValido('999.999-1'));
        $this->assertFalse(RutChileno::esValido('123456785'));
        $this->assertFalse(RutChileno::esValido(''));
        $this->assertFalse(RutChileno::esValido('AB.CDE.FGH-K'));
    }

    public function test_formatea_rut_y_ejecuta_regla_de_validacion_laravel(): void
    {
        $this->assertSame('12.345.678-5', RutChileno::formatear(12345678));
        $this->assertSame('11.111.112-K', RutChileno::formatear(11111112));

        $regla = new RutChileno;

        $erroresValido = [];
        $regla->validate('rut', '12.345.678-5', function (string $mensaje) use (&$erroresValido): void {
            $erroresValido[] = $mensaje;
        });
        $this->assertSame([], $erroresValido);

        $erroresInvalido = [];
        $regla->validate('rut', '12.345.678-0', function (string $mensaje) use (&$erroresInvalido): void {
            $erroresInvalido[] = $mensaje;
        });
        $this->assertCount(1, $erroresInvalido);

        $erroresTipoInvalido = [];
        $regla->validate('rut', 12345678, function (string $mensaje) use (&$erroresTipoInvalido): void {
            $erroresTipoInvalido[] = $mensaje;
        });
        $this->assertCount(1, $erroresTipoInvalido);
    }
}
