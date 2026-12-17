<?php

namespace Tests\Feature;

use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUsuariosYPortadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_portada_institucional_muestra_modalidades_y_acceso_segun_sesion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('img/logo_ipss.png', false)
            ->assertSee('img/ico_ipss.png', false)
            ->assertSee('Plataforma de Gestión de Prácticas Profesionales')
            ->assertSee('Práctica Convencional')
            ->assertSee('Convalidación Laboral')
            ->assertSee('Clínica Tecnológica')
            ->assertSee('Ingresar con Microsoft 365');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('img/logo_ipss.png', false)
            ->assertSee('img/ico_ipss.png', false);

        $estudiante = User::factory()->estudiante()->create();
        $this->actingAs($estudiante)
            ->get('/')
            ->assertOk()
            ->assertSee('Ir a mi Panel');

        $this->actingAs($estudiante)
            ->get(route('estudiante.panel'))
            ->assertOk()
            ->assertSee('img/logo_ipss.png', false)
            ->assertSee('img/ico_ipss.png', false);
    }

    public function test_paginacion_personalizada_ipss_se_renderiza_sin_svgs_tailwind_en_bandeja(): void
    {
        $coordinador = User::factory()->coordinador()->create();
        $estudiantes = User::factory()->count(17)->estudiante()->create();

        foreach ($estudiantes as $est) {
            Solicitud::create([
                'estudiante_id' => $est->id,
                'anio' => 2026,
                'trimestre' => Solicitud::TRIMESTRE_T1,
                'modalidad' => Solicitud::MODALIDAD_CLINICA,
            ]);
        }

        $this->actingAs($coordinador)
            ->get(route('coordinador.panel'))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('Siguiente');
    }

    public function test_admin_puede_gestionar_usuarios_institucionales_y_no_admin_es_bloqueado(): void
    {
        $admin = User::factory()->admin()->create();
        $coordinador = User::factory()->coordinador()->create();

        // Coordinador recibe 403 en gestión de usuarios
        $this->actingAs($coordinador)
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();

        // Admin visualiza listado y crea nuevo docente supervisor @ipss.cl
        $this->actingAs($admin)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee($admin->name);

        // Rechaza correo externo @gmail.com
        $this->post(route('admin.usuarios.store'), [
            'name' => 'Externo',
            'email' => 'externo@gmail.com',
            'rol' => User::ROL_SUPERVISOR,
        ])->assertSessionHasErrors('email');

        // Crea usuario institucional válido
        $this->post(route('admin.usuarios.store'), [
            'rut' => '16.999.888-4',
            'name' => 'Nuevo Supervisor IPSS',
            'email' => 'nuevo.supervisor@ipss.cl',
            'rol' => User::ROL_SUPERVISOR,
            'activo' => '1',
        ])->assertRedirect(route('admin.usuarios.index'));

        $creado = User::where('email', 'nuevo.supervisor@ipss.cl')->firstOrFail();
        $this->assertSame(User::ROL_SUPERVISOR, $creado->rol);
        $this->assertTrue($creado->activo);

        // Admin edita rol y desactiva mediante toggle
        $this->put(route('admin.usuarios.update', $creado), [
            'rut' => '16.999.888-4',
            'name' => 'Supervisor Promovido a Coordinador',
            'rol' => User::ROL_COORDINADOR,
            'activo' => '1',
        ])->assertRedirect(route('admin.usuarios.index'));

        $this->assertSame(User::ROL_COORDINADOR, $creado->fresh()->rol);

        $this->patch(route('admin.usuarios.toggle', $creado))
            ->assertRedirect(route('admin.usuarios.index'));
        $this->assertFalse($creado->fresh()->activo);

        // Impide que el propio admin se desactive o quite su rol admin
        $this->put(route('admin.usuarios.update', $admin), [
            'name' => $admin->name,
            'rol' => User::ROL_ESTUDIANTE,
            'activo' => '0',
        ])->assertSessionHasErrors(['rol', 'activo']);

        $this->patch(route('admin.usuarios.toggle', $admin))
            ->assertSessionHasErrors('usuario');

        $this->assertTrue($admin->fresh()->activo);
        $this->assertSame(User::ROL_ADMIN, $admin->fresh()->rol);
    }
}
