<?php

namespace Tests\Feature;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ControladoresYVistasTest extends TestCase
{
    use RefreshDatabase;

    public function test_flujo_http_convencional_validacion_subsanacion_aprobacion_y_descarga_privada(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);
        Storage::fake('public');

        $estudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create([
            'rut' => '20.555.666-7',
        ]);
        $otroEstudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create();
        $coordinador = User::factory()->coordinador()->create();
        $supervisor = User::factory()->supervisor()->create();

        // 1. Estudiante accede a formulario y valida rechazo de archivo no PDF
        $this->actingAs($estudiante)
            ->get(route('estudiante.solicitudes.create'))
            ->assertOk()
            ->assertSee('Nueva Postulación de Práctica');

        $archivoInvalido = UploadedFile::fake()->createWithContent('malo.txt', 'no es pdf');
        $this->post(route('estudiante.solicitudes.store'), [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'empresa_nombre' => 'Tech Sur SpA',
            'empresa_rut' => '76.111.222-8',
            'supervisor_empresa_nombre' => 'Mario Rojas',
            'supervisor_empresa_email' => 'mrojas@techsur.cl',
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => $archivoInvalido,
        ])->assertSessionHasErrors(DocumentoSolicitud::TIPO_FICHA_FIRMADA);

        // 2. Envío válido con PDF
        $fichaPdf = UploadedFile::fake()->createWithContent('ficha.pdf', "%PDF-1.4\n%Ficha v1\n%%EOF");
        $respuestaStore = $this->post(route('estudiante.solicitudes.store'), [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
            'empresa_nombre' => 'Tech Sur SpA',
            'empresa_rut' => '76.111.222-8',
            'supervisor_empresa_nombre' => 'Mario Rojas',
            'supervisor_empresa_email' => 'mrojas@techsur.cl',
            'funciones_declaradas' => 'Desarrollo Laravel.',
            DocumentoSolicitud::TIPO_FICHA_FIRMADA => $fichaPdf,
        ]);

        $solicitud = Solicitud::firstOrFail();
        $respuestaStore->assertRedirect(route('estudiante.solicitudes.show', $solicitud));

        $this->get(route('estudiante.panel'))
            ->assertOk()
            ->assertSee('Tech Sur SpA');

        // 3. Coordinador revisa, intenta observar sin motivo (falla validación) y luego observa con motivo
        $this->actingAs($coordinador)
            ->get(route('coordinador.panel', ['trimestre' => 'T1', 'buscar' => '20.555']))
            ->assertOk()
            ->assertSee($estudiante->name);

        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_EN_REVISION,
        ])->assertRedirect(route('coordinador.solicitudes.show', $solicitud));

        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_CON_OBSERVACIONES,
            'motivo_u_observacion' => '',
        ])->assertSessionHasErrors('motivo_u_observacion');

        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_CON_OBSERVACIONES,
            'motivo_u_observacion' => 'Falta timbre empresarial.',
        ])->assertRedirect(route('coordinador.solicitudes.show', $solicitud));

        // 4. Estudiante subsana adjuntando v2
        $fichaV2 = UploadedFile::fake()->createWithContent('ficha_v2.pdf', "%PDF-1.4\n%Ficha v2\n%%EOF");
        $this->actingAs($estudiante)
            ->post(route('estudiante.solicitudes.subsanar', $solicitud), [
                'empresa_nombre' => 'Tech Sur SpA',
                DocumentoSolicitud::TIPO_FICHA_FIRMADA => $fichaV2,
                'comentario' => 'Timbre agregado.',
            ])->assertRedirect(route('estudiante.solicitudes.show', $solicitud));

        $this->assertSame(Solicitud::ESTADO_ENVIADA, $solicitud->fresh()->estado);

        // 5. Coordinador aprueba y asigna supervisor -> emite Seguro Escolar PDF descargable
        $this->actingAs($coordinador);
        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_EN_REVISION,
        ]);
        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_APROBADA,
            'supervisor_id' => $supervisor->id,
        ])->assertRedirect(route('coordinador.solicitudes.show', $solicitud));

        $seguro = $solicitud->documentos()
            ->where('tipo_documento', DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR)
            ->firstOrFail();

        // Dueño y supervisor asignado pueden descargar; otro estudiante recibe 403
        $this->actingAs($estudiante)
            ->get(route('documentos.descargar', $seguro))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($supervisor)
            ->get(route('supervisor.panel'))
            ->assertOk()
            ->assertSee($estudiante->name);

        $this->actingAs($supervisor)
            ->get(route('documentos.descargar', $seguro))
            ->assertOk();

        $this->actingAs($otroEstudiante)
            ->get(route('documentos.descargar', $seguro))
            ->assertForbidden();
    }

    public function test_flujo_http_convalidacion_exige_12_meses_y_activa_eva(): void
    {
        Storage::fake(DocumentoSolicitud::DISCO_PRIVADO);

        $estudiante = User::factory()->estudiante(User::NIVEL_INGENIERIA)->create();
        $coordinador = User::factory()->coordinador()->create();

        $cotizaciones = UploadedFile::fake()->createWithContent('cotiz.pdf', "%PDF-1.4\n%Cotiz\n%%EOF");
        $rtm = UploadedFile::fake()->createWithContent('rtm.pdf', "%PDF-1.4\n%RTM\n%%EOF");

        // Rechaza 9 meses en FormRequest
        $this->actingAs($estudiante)
            ->post(route('estudiante.solicitudes.store'), [
                'anio' => 2026,
                'trimestre' => Solicitud::TRIMESTRE_T3,
                'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
                'empresa_nombre' => 'Banco Demo',
                'meses_experiencia_declarados' => 9,
                DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES => $cotizaciones,
                DocumentoSolicitud::TIPO_RTM_INICIAL => $rtm,
            ])->assertSessionHasErrors('meses_experiencia_declarados');

        // Acepta 15 meses
        $this->post(route('estudiante.solicitudes.store'), [
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T3,
            'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
            'empresa_nombre' => 'Banco Demo',
            'meses_experiencia_declarados' => 15,
            DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES => $cotizaciones,
            DocumentoSolicitud::TIPO_RTM_INICIAL => $rtm,
        ])->assertRedirect();

        $solicitud = Solicitud::firstOrFail();

        $this->actingAs($coordinador);
        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_EN_REVISION,
        ]);
        $this->post(route('coordinador.solicitudes.transicionar', $solicitud), [
            'estado_nuevo' => Solicitud::ESTADO_APROBADA,
        ]);

        $solicitud->refresh();
        $this->assertFalse($solicitud->seguro_escolar_emitido);
        $this->assertTrue($solicitud->recordatorio_eva_enviado);

        $this->actingAs($estudiante)
            ->get(route('estudiante.solicitudes.show', $solicitud))
            ->assertOk()
            ->assertSee('Recordatorio EVA activo');
    }

    public function test_flujo_http_clinica_tecnologica_grupos_2_a_3_y_panel_admin(): void
    {
        $estudiantes = User::factory()->count(4)->estudiante(User::NIVEL_INGENIERIA)->create();
        $coordinador = User::factory()->coordinador()->create();
        $admin = User::factory()->admin()->create();

        $solicitudes = $estudiantes->map(function (User $est) {
            $this->actingAs($est)
                ->post(route('estudiante.solicitudes.store'), [
                    'anio' => 2026,
                    'trimestre' => Solicitud::TRIMESTRE_T3,
                    'modalidad' => Solicitud::MODALIDAD_CLINICA,
                    'funciones_declaradas' => 'Proyecto Clínica IPSS.',
                ])->assertRedirect();

            return Solicitud::where('estudiante_id', $est->id)->firstOrFail();
        });

        // Estudiante 1 crea grupo
        $this->actingAs($estudiantes[0])
            ->post(route('estudiante.grupos.store'), [
                'solicitud_id' => $solicitudes[0]->id,
                'nombre_grupo' => 'Equipo Clínica Web',
            ])->assertRedirect(route('estudiante.grupos.index'));

        $grupo = GrupoTaller::firstOrFail();

        // Estudiantes 2 y 3 se unen -> grupo pasa a completo (3/3)
        $this->actingAs($estudiantes[1])
            ->post(route('estudiante.grupos.unirse', $grupo), [
                'solicitud_id' => $solicitudes[1]->id,
            ])->assertRedirect(route('estudiante.grupos.index'));

        $this->actingAs($estudiantes[2])
            ->post(route('estudiante.grupos.unirse', $grupo), [
                'solicitud_id' => $solicitudes[2]->id,
            ])->assertRedirect(route('estudiante.grupos.index'));

        $this->assertSame(GrupoTaller::ESTADO_COMPLETO, $grupo->fresh()->estado_grupo);

        // Estudiante 4 bloqueado por Policy al intentar unirse (403)
        $this->actingAs($estudiantes[3])
            ->post(route('estudiante.grupos.unirse', $grupo), [
                'solicitud_id' => $solicitudes[3]->id,
            ])->assertForbidden();

        // Coordinador valida grupo y Admin consulta métricas
        $this->actingAs($coordinador)
            ->get(route('coordinador.grupos.index'))
            ->assertOk()
            ->assertSee('Equipo Clínica Web');

        $this->post(route('coordinador.grupos.validar', $grupo))
            ->assertRedirect(route('coordinador.grupos.index'));

        $this->assertSame(GrupoTaller::ESTADO_VALIDADO, $grupo->fresh()->estado_grupo);

        $this->actingAs($admin)
            ->get(route('admin.panel'))
            ->assertOk()
            ->assertSee('Panel General de Administración IPSS');
    }

    public function test_vistas_muestran_etiquetas_legibles_de_estados_sin_guiones_bajos(): void
    {
        $estudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create();
        $coordinador = User::factory()->coordinador()->create();

        $solicitud = Solicitud::create([
            'estudiante_id' => $estudiante->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
            'estado' => Solicitud::ESTADO_ENVIADA,
            'funciones_declaradas' => 'Proyecto Clínica IPSS.',
            'fecha_envio' => now(),
        ]);

        $this->actingAs($coordinador)
            ->post(route('coordinador.solicitudes.transicionar', $solicitud), [
                'estado_nuevo' => Solicitud::ESTADO_EN_REVISION,
            ])
            ->assertRedirect(route('coordinador.solicitudes.show', $solicitud));

        $this->assertSame('En revisión', Solicitud::etiquetaEstado(Solicitud::ESTADO_EN_REVISION));
        $this->assertSame('Con observaciones', Solicitud::etiquetaEstado(Solicitud::ESTADO_CON_OBSERVACIONES));

        $this->actingAs($coordinador)
            ->get(route('coordinador.solicitudes.show', $solicitud))
            ->assertOk()
            ->assertSee('En revisión')
            ->assertSee('Con observaciones')
            ->assertDontSee('<strong>en_revision</strong>', false)
            ->assertDontSee('enviada ➔', false);

        $this->actingAs($coordinador)
            ->get(route('coordinador.panel'))
            ->assertOk()
            ->assertSee('EN REVISIÓN')
            ->assertSee('En revisión');
    }

    public function test_vistas_principales_incluyen_estructura_responsiva_para_movil(): void
    {
        $coordinador = User::factory()->coordinador()->create();
        $admin = User::factory()->admin()->create();
        $estudiante = User::factory()->estudiante(User::NIVEL_TECNICO)->create();

        $solicitud = Solicitud::create([
            'estudiante_id' => $estudiante->id,
            'anio' => 2026,
            'trimestre' => Solicitud::TRIMESTRE_T1,
            'modalidad' => Solicitud::MODALIDAD_CLINICA,
            'estado' => Solicitud::ESTADO_ENVIADA,
            'funciones_declaradas' => 'Proyecto Clínica IPSS.',
            'fecha_envio' => now(),
        ]);

        $this->actingAs($coordinador)
            ->post(route('coordinador.solicitudes.transicionar', $solicitud), [
                'estado_nuevo' => Solicitud::ESTADO_EN_REVISION,
            ])
            ->assertRedirect(route('coordinador.solicitudes.show', $solicitud));

        $this->actingAs($coordinador)
            ->get(route('coordinador.panel'))
            ->assertOk()
            ->assertSee('id="topbar-menu-toggle"', false)
            ->assertSee('class="kpi-grid"', false)
            ->assertSee('class="span-2"', false)
            ->assertSee('class="table-responsive"', false)
            ->assertSee('class="table-mobile-cards"', false)
            ->assertSee('data-label="Estudiante"', false)
            ->assertDontSee('style="grid-column: span 2;"', false);

        $this->actingAs($coordinador)
            ->get(route('coordinador.solicitudes.show', $solicitud))
            ->assertOk()
            ->assertSee('class="table-responsive"', false)
            ->assertSee('class="table-mobile-cards"', false)
            ->assertSee('data-label="Transición"', false);

        $this->actingAs($admin)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertSee('class="table-responsive"', false)
            ->assertSee('class="table-mobile-cards"', false)
            ->assertSee('data-label="Acciones"', false);
    }
}
