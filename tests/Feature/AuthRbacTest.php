<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_microsoft_sso_aprovisiona_estudiante_institucional_y_vincula_coordinador_existente(): void
    {
        // 1. Nuevo estudiante @estudiante.ipss.cl -> crea cuenta y entra a /estudiante/panel
        $msEstudiante = $this->mockSocialiteUser('ms-uid-100', 'Ana Morales', 'ana.morales@estudiante.ipss.cl');
        Socialite::shouldReceive('driver')->with('microsoft')->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($msEstudiante);

        $response = $this->get(route('auth.microsoft.callback'));
        $response->assertRedirect(route('estudiante.panel'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'ana.morales@estudiante.ipss.cl',
            'microsoft_id' => 'ms-uid-100',
            'rol' => User::ROL_ESTUDIANTE,
            'activo' => true,
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 2. Coordinador pre-registrado sin microsoft_id -> vincula ID y entra a /coordinador/panel
        $coordinador = User::factory()->coordinador()->create([
            'email' => 'coord.ti@ipss.cl',
            'microsoft_id' => null,
        ]);

        $msCoord = $this->mockSocialiteUser('ms-uid-200', 'Coordinador TI', 'coord.ti@ipss.cl');
        Socialite::shouldReceive('driver')->with('microsoft')->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($msCoord);

        $responseCoord = $this->get(route('auth.microsoft.callback'));
        $responseCoord->assertRedirect(route('coordinador.panel'));
        $this->assertAuthenticatedAs($coordinador->fresh());
        $this->assertSame('ms-uid-200', $coordinador->fresh()->microsoft_id);
    }

    public function test_microsoft_sso_rechaza_correos_externos_y_cuentas_desactivadas(): void
    {
        // Correo externo @gmail.com
        $msExterno = $this->mockSocialiteUser('ms-uid-ext', 'Usuario Externo', 'persona@gmail.com');
        Socialite::shouldReceive('driver')->with('microsoft')->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($msExterno);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('auth');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'persona@gmail.com']);

        // Cuenta institucional desactivada
        User::factory()->estudiante()->create([
            'email' => 'inactivo@ipss.cl',
            'activo' => false,
        ]);

        $msInactivo = $this->mockSocialiteUser('ms-uid-inact', 'Inactivo', 'inactivo@ipss.cl');
        Socialite::shouldReceive('driver')->with('microsoft')->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($msInactivo);

        $this->get(route('auth.microsoft.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('auth');

        $this->assertGuest();
    }

    public function test_login_local_funciona_en_desarrollo_y_se_bloquea_en_produccion(): void
    {
        $supervisor = User::factory()->supervisor()->create([
            'email' => 'sup.local@ipss.cl',
            'password' => Hash::make('secret123'),
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Ingresar con Microsoft 365');

        $this->post(route('login.local'), [
            'email' => 'sup.local@ipss.cl',
            'password' => 'secret123',
        ])->assertRedirect(route('supervisor.panel'));

        $this->assertAuthenticatedAs($supervisor);
        $this->post(route('logout'))->assertRedirect(route('login'));

        // En producción no se permite el formulario local (incluso enviando token CSRF válido)
        $this->app->detectEnvironment(fn () => 'production');
        $this->withSession(['_token' => 'csrf-test'])
            ->post(route('login.local'), [
                '_token' => 'csrf-test',
                'email' => 'sup.local@ipss.cl',
                'password' => 'secret123',
            ])->assertForbidden();
    }

    public function test_middlewares_rbac_protegen_paneles_por_rol_y_estado_activo(): void
    {
        // Invitado -> redirige a login
        $this->get(route('coordinador.panel'))->assertRedirect(route('login'));

        $estudiante = User::factory()->estudiante()->create();
        $coordinador = User::factory()->coordinador()->create();
        $supervisor = User::factory()->supervisor()->create();
        $admin = User::factory()->admin()->create();

        // Estudiante solo entra a estudiante.panel
        $this->actingAs($estudiante);
        $this->get(route('estudiante.panel'))->assertOk();
        $this->get(route('coordinador.panel'))->assertForbidden();
        $this->get(route('supervisor.panel'))->assertForbidden();
        $this->get(route('admin.panel'))->assertForbidden();

        // Coordinador entra a coordinador.panel, no a admin.panel
        $this->actingAs($coordinador);
        $this->get(route('coordinador.panel'))->assertOk();
        $this->get(route('estudiante.panel'))->assertForbidden();
        $this->get(route('admin.panel'))->assertForbidden();

        // Supervisor entra a supervisor.panel
        $this->actingAs($supervisor);
        $this->get(route('supervisor.panel'))->assertOk();
        $this->get(route('coordinador.panel'))->assertForbidden();

        // Admin entra a paneles de gestión
        $this->actingAs($admin);
        $this->get(route('admin.panel'))->assertOk();
        $this->get(route('coordinador.panel'))->assertOk();
        $this->get(route('supervisor.panel'))->assertOk();

        // Cuenta desactivada estando autenticada -> cierra sesión y redirige a login
        $estudiante->update(['activo' => false]);
        $this->actingAs($estudiante->fresh())
            ->get(route('estudiante.panel'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_policies_autorizan_solicitudes_documentos_y_grupos_segun_rol_y_reglas(): void
    {
        $dueno = User::factory()->estudiante()->create();
        $otroEstudiante = User::factory()->estudiante()->create();
        $supervisorAsignado = User::factory()->supervisor()->create();
        $otroSupervisor = User::factory()->supervisor()->create();
        $coordinador = User::factory()->coordinador()->create();

        $solicitudObs = Solicitud::create([
            'estudiante_id' => $dueno->id,
            'supervisor_id' => $supervisorAsignado->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'estado' => Solicitud::ESTADO_CON_OBSERVACIONES,
        ]);

        $documento = DocumentoSolicitud::create([
            'solicitud_id' => $solicitudObs->id,
            'subido_por' => $dueno->id,
            'tipo_documento' => DocumentoSolicitud::TIPO_FICHA_FIRMADA,
            'nombre_original' => 'ficha.pdf',
            'ruta_privada' => 'solicitudes/2026/T1/ficha.pdf',
            'peso_kb' => 120,
        ]);

        // SolicitudPolicy
        $this->assertTrue(Gate::forUser($dueno)->allows('view', $solicitudObs));
        $this->assertTrue(Gate::forUser($dueno)->allows('subsanar', $solicitudObs));
        $this->assertTrue(Gate::forUser($dueno)->allows('anular', $solicitudObs));
        $this->assertFalse(Gate::forUser($dueno)->allows('revisar', $solicitudObs));

        $this->assertFalse(Gate::forUser($otroEstudiante)->allows('view', $solicitudObs));
        $this->assertTrue(Gate::forUser($supervisorAsignado)->allows('view', $solicitudObs));
        $this->assertFalse(Gate::forUser($otroSupervisor)->allows('view', $solicitudObs));
        $this->assertTrue(Gate::forUser($coordinador)->allows('revisar', $solicitudObs));

        // DocumentoSolicitudPolicy
        $this->assertTrue(Gate::forUser($dueno)->allows('view', $documento));
        $this->assertTrue(Gate::forUser($supervisorAsignado)->allows('view', $documento));
        $this->assertTrue(Gate::forUser($coordinador)->allows('view', $documento));
        $this->assertFalse(Gate::forUser($otroEstudiante)->allows('view', $documento));
        $this->assertFalse(Gate::forUser($otroSupervisor)->allows('view', $documento));

        // GrupoTallerPolicy: solo clínica tecnológica + rango 2-3 para validar
        $solClinica1 = Solicitud::create([
            'estudiante_id' => $dueno->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);
        $solClinica2 = Solicitud::create([
            'estudiante_id' => $otroEstudiante->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
        ]);

        $grupo = GrupoTaller::create([
            'nombre_grupo' => 'Equipo Clínica RBAC',
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
        ]);
        $grupo->estudiantes()->attach($dueno->id, ['solicitud_id' => $solClinica1->id]);

        $this->assertFalse(Gate::forUser($dueno)->allows('create', [GrupoTaller::class, $solicitudObs]));
        $this->assertTrue(Gate::forUser($otroEstudiante)->allows('join', [$grupo, $solClinica2]));
        $this->assertFalse(Gate::forUser($coordinador)->allows('validateGroup', $grupo));

        $grupo->estudiantes()->attach($otroEstudiante->id, ['solicitud_id' => $solClinica2->id]);
        $this->assertTrue(Gate::forUser($coordinador)->allows('validateGroup', $grupo));
    }

    private function mockSocialiteUser(string $id, string $name, string $email): SocialiteUser
    {
        $mock = Mockery::mock(SocialiteUser::class);
        $mock->shouldReceive('getId')->andReturn($id);
        $mock->shouldReceive('getName')->andReturn($name);
        $mock->shouldReceive('getEmail')->andReturn($email);

        return $mock;
    }
}
