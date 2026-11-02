<?php

namespace Database\Seeders;

use App\Models\DocumentoSolicitud;
use App\Models\GrupoTaller;
use App\Models\GrupoTallerUser;
use App\Models\HistorialEstado;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class SolicitudesPracticasSeeder extends Seeder
{
    /**
     * Pobla solicitudes en las 3 modalidades, documentos PDF en almacenamiento privado (ISO 25010),
     * trazabilidad de estados y grupos de Taller de Integración (2 a 3 integrantes).
     */
    public function run(): void
    {
        $coordInformatica = User::where('email', 'coordinador.informatica@ipss.cl')->firstOrFail();
        $coordNegocios = User::where('email', 'coordinador.negocios@ipss.cl')->firstOrFail();
        $supInformatica = User::where('email', 'supervisor.informatica@ipss.cl')->firstOrFail();
        $supRedes = User::where('email', 'supervisor.redes@ipss.cl')->firstOrFail();

        // =====================================================================
        // 1. MODALIDAD CONVENCIONAL (360 hrs, empresa, ficha PDF, taller individual)
        // =====================================================================

        // Caso 1A: Convencional APROBADA (T1 Técnico) -> Emite Seguro Escolar PDF
        $camila = User::where('email', 'camila.munoz@ipss.cl')->firstOrFail();
        $solCamila = Solicitud::updateOrCreate(
            ['estudiante_id' => $camila->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T1],
            [
                'supervisor_id' => $supInformatica->id,
                'revisado_por' => $coordInformatica->id,
                'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
                'estado' => Solicitud::ESTADO_APROBADA,
                'empresa_nombre' => 'Servicios Tecnológicos Andinos SpA',
                'empresa_rut' => '76.543.210-9',
                'supervisor_empresa_nombre' => 'Marcelo Navarro Díaz',
                'supervisor_empresa_email' => 'mnavarro@tecnoandinos.cl',
                'supervisor_empresa_telefono' => '+56987654321',
                'funciones_declaradas' => 'Desarrollo y mantención de módulos web internos en PHP/Laravel y soporte a bases de datos relacionales.',
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'seguro_escolar_emitido' => true,
                'recordatorio_eva_enviado' => false,
                'observacion_actual' => null,
                'fecha_envio' => now()->subDays(10),
                'fecha_resolucion' => now()->subDays(3),
            ]
        );

        $this->registrarDocumentoPrivado(
            $solCamila,
            $camila,
            DocumentoSolicitud::TIPO_FICHA_FIRMADA,
            'ficha_inscripcion_camila_munoz.pdf'
        );
        $this->registrarDocumentoPrivado(
            $solCamila,
            $coordInformatica,
            DocumentoSolicitud::TIPO_CARTA_SEGURO_ESCOLAR,
            'carta_seguro_escolar_camila_munoz.pdf'
        );
        $this->sincronizarHistorial($solCamila, [
            ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $camila, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordInformatica, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_EN_REVISION, 'nuevo' => Solicitud::ESTADO_APROBADA, 'autor' => $coordInformatica, 'motivo' => 'Documentación completa y centro de práctica validado. Seguro escolar emitido.'],
        ]);

        // Caso 1B: Convencional ENVIADA (T3 Ingeniería) -> Pendiente en bandeja de Coordinador
        $diego = User::where('email', 'diego.soto@ipss.cl')->firstOrFail();
        $solDiego = Solicitud::updateOrCreate(
            ['estudiante_id' => $diego->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T3],
            [
                'supervisor_id' => null,
                'revisado_por' => null,
                'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
                'estado' => Solicitud::ESTADO_ENVIADA,
                'empresa_nombre' => 'Soluciones Digitales Sur Ltda.',
                'empresa_rut' => '77.123.456-K',
                'supervisor_empresa_nombre' => 'Andrea Poblete Vera',
                'supervisor_empresa_email' => 'apoblete@solucionessur.cl',
                'supervisor_empresa_telefono' => '+56991234567',
                'funciones_declaradas' => 'Integración de APIs REST, automatización de pruebas funcionales y despliegue en contenedores.',
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'seguro_escolar_emitido' => false,
                'recordatorio_eva_enviado' => false,
                'observacion_actual' => null,
                'fecha_envio' => now()->subDay(),
                'fecha_resolucion' => null,
            ]
        );

        $this->registrarDocumentoPrivado(
            $solDiego,
            $diego,
            DocumentoSolicitud::TIPO_FICHA_FIRMADA,
            'ficha_inscripcion_diego_soto.pdf'
        );
        $this->sincronizarHistorial($solDiego, [
            ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $diego, 'motivo' => null],
        ]);

        // Caso 1C: Convencional CON OBSERVACIONES (T1 Técnico) -> Exige motivo obligatorio
        $valentina = User::where('email', 'valentina.rojas@ipss.cl')->firstOrFail();
        $motivoObservacionValentina = 'La ficha de inscripción adjunta no presenta firma ni timbre del representante de la empresa receptora.';
        $solValentina = Solicitud::updateOrCreate(
            ['estudiante_id' => $valentina->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T1],
            [
                'supervisor_id' => null,
                'revisado_por' => $coordNegocios->id,
                'modalidad' => Solicitud::MODALIDAD_CONVENCIONAL,
                'estado' => Solicitud::ESTADO_CON_OBSERVACIONES,
                'empresa_nombre' => 'Comercializadora Pacífico S.A.',
                'empresa_rut' => '96.876.543-1',
                'supervisor_empresa_nombre' => 'Jorge Henríquez Mora',
                'supervisor_empresa_email' => 'jhenriquez@compacifico.cl',
                'supervisor_empresa_telefono' => '+56976543210',
                'funciones_declaradas' => 'Apoyo en control de gestión administrativa, conciliación de proveedores y reportería financiera.',
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'seguro_escolar_emitido' => false,
                'recordatorio_eva_enviado' => false,
                'observacion_actual' => $motivoObservacionValentina,
                'fecha_envio' => now()->subDays(6),
                'fecha_resolucion' => null,
            ]
        );

        $this->registrarDocumentoPrivado(
            $solValentina,
            $valentina,
            DocumentoSolicitud::TIPO_FICHA_FIRMADA,
            'ficha_inscripcion_valentina_rojas.pdf'
        );
        $this->sincronizarHistorial($solValentina, [
            ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $valentina, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordNegocios, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_EN_REVISION, 'nuevo' => Solicitud::ESTADO_CON_OBSERVACIONES, 'autor' => $coordNegocios, 'motivo' => $motivoObservacionValentina],
        ]);

        // =====================================================================
        // 2. MODALIDAD CONVALIDACIÓN (Mín 12 meses, RTM inicial, sin seguro, EVA activo)
        // =====================================================================

        // Caso 2A: Convalidación APROBADA (T3 Ingeniería, 18 meses)
        $matias = User::where('email', 'matias.contreras@ipss.cl')->firstOrFail();
        $solMatias = Solicitud::updateOrCreate(
            ['estudiante_id' => $matias->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T3],
            [
                'supervisor_id' => $supInformatica->id,
                'revisado_por' => $coordInformatica->id,
                'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
                'estado' => Solicitud::ESTADO_APROBADA,
                'empresa_nombre' => 'Fintech Austral S.A.',
                'empresa_rut' => '76.998.877-6',
                'supervisor_empresa_nombre' => 'Claudia Sanhueza León',
                'supervisor_empresa_email' => 'csanhueza@fintechaustral.cl',
                'supervisor_empresa_telefono' => '+56982223344',
                'funciones_declaradas' => 'Desarrollador Backend en equipo de medios de pago electrónicos y conciliación bancaria.',
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'meses_experiencia_declarados' => 18,
                'seguro_escolar_emitido' => false, // Regla: Convalidación NO emite seguro escolar
                'recordatorio_eva_enviado' => true, // Regla: Activa recordatorio para RTM final en EVA
                'observacion_actual' => null,
                'fecha_envio' => now()->subDays(12),
                'fecha_resolucion' => now()->subDays(4),
            ]
        );

        $this->registrarDocumentoPrivado(
            $solMatias,
            $matias,
            DocumentoSolicitud::TIPO_CERTIFICADO_ANTIGUEDAD,
            'certificado_antiguedad_matias_contreras.pdf'
        );
        $this->registrarDocumentoPrivado(
            $solMatias,
            $matias,
            DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES,
            'cotizaciones_12m_matias_contreras.pdf'
        );
        $this->registrarDocumentoPrivado(
            $solMatias,
            $matias,
            DocumentoSolicitud::TIPO_RTM_INICIAL,
            'rtm_inicial_matias_contreras.pdf'
        );
        $this->sincronizarHistorial($solMatias, [
            ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $matias, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordInformatica, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_EN_REVISION, 'nuevo' => Solicitud::ESTADO_APROBADA, 'autor' => $coordInformatica, 'motivo' => 'Acredita 18 meses continuos en funciones de la especialidad y RTM inicial visado.'],
        ]);

        // Caso 2B: Convalidación RECHAZADA (T3 Ingeniería -> incumple mínimo de 12 meses)
        $francisca = User::where('email', 'francisca.silva@ipss.cl')->firstOrFail();
        $motivoRechazoFrancisca = 'El certificado de cotizaciones acredita únicamente 8 meses de antigüedad laboral en el área; el reglamento exige un mínimo estricto de 12 meses.';
        $solFrancisca = Solicitud::updateOrCreate(
            ['estudiante_id' => $francisca->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T3],
            [
                'supervisor_id' => null,
                'revisado_por' => $coordNegocios->id,
                'modalidad' => Solicitud::MODALIDAD_CONVALIDACION,
                'estado' => Solicitud::ESTADO_RECHAZADA,
                'empresa_nombre' => 'Consultora Gestión Integral Ltda.',
                'empresa_rut' => '78.112.233-4',
                'supervisor_empresa_nombre' => 'Esteban Bravo Núñez',
                'supervisor_empresa_email' => 'ebravo@gestionintegral.cl',
                'supervisor_empresa_telefono' => '+56971112233',
                'funciones_declaradas' => 'Asistente de operaciones comerciales y facturación.',
                'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                'meses_experiencia_declarados' => 8,
                'seguro_escolar_emitido' => false,
                'recordatorio_eva_enviado' => false,
                'observacion_actual' => $motivoRechazoFrancisca,
                'fecha_envio' => now()->subDays(9),
                'fecha_resolucion' => now()->subDays(2),
            ]
        );

        $this->registrarDocumentoPrivado(
            $solFrancisca,
            $francisca,
            DocumentoSolicitud::TIPO_CERTIFICADO_COTIZACIONES,
            'cotizaciones_francisca_silva.pdf'
        );
        $this->registrarDocumentoPrivado(
            $solFrancisca,
            $francisca,
            DocumentoSolicitud::TIPO_RTM_INICIAL,
            'rtm_inicial_francisca_silva.pdf'
        );
        $this->sincronizarHistorial($solFrancisca, [
            ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $francisca, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordNegocios, 'motivo' => null],
            ['anterior' => Solicitud::ESTADO_EN_REVISION, 'nuevo' => Solicitud::ESTADO_RECHAZADA, 'autor' => $coordNegocios, 'motivo' => $motivoRechazoFrancisca],
        ]);

        // =====================================================================
        // 3. MODALIDAD CLÍNICA TECNOLÓGICA (Sin empresa externa, Taller Grupal 2 a 3)
        // =====================================================================

        // Equipo 1 (T3 Ingeniería): 3 integrantes (máximo permitido, estado 'validado')
        $grupoPortal = GrupoTaller::updateOrCreate(
            ['nombre_grupo' => 'Clínica Tecnológica — Equipo Portal Estudiantil', 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T3],
            [
                'min_integrantes' => GrupoTaller::MIN_INTEGRANTES,
                'max_integrantes' => GrupoTaller::MAX_INTEGRANTES,
                'estado_grupo' => GrupoTaller::ESTADO_VALIDADO,
            ]
        );

        $emailsEquipo1 = [
            'sebastian.morales@ipss.cl',
            'catalina.castro@ipss.cl',
            'benjamin.vargas@ipss.cl',
        ];

        foreach ($emailsEquipo1 as $email) {
            $estudiante = User::where('email', $email)->firstOrFail();
            $solicitud = Solicitud::updateOrCreate(
                ['estudiante_id' => $estudiante->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T3],
                [
                    'supervisor_id' => $supInformatica->id,
                    'revisado_por' => $coordInformatica->id,
                    'modalidad' => Solicitud::MODALIDAD_CLINICA,
                    'estado' => Solicitud::ESTADO_APROBADA,
                    'empresa_nombre' => null,
                    'empresa_rut' => null,
                    'supervisor_empresa_nombre' => null,
                    'supervisor_empresa_email' => null,
                    'supervisor_empresa_telefono' => null,
                    'funciones_declaradas' => 'Desarrollo colaborativo en célula interna de Clínica Tecnológica IPSS.',
                    'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                    'seguro_escolar_emitido' => false,
                    'recordatorio_eva_enviado' => false,
                    'observacion_actual' => null,
                    'fecha_envio' => now()->subDays(8),
                    'fecha_resolucion' => now()->subDays(1),
                ]
            );

            $slug = str_replace(['@ipss.cl', '.'], ['', '_'], $email);
            $this->registrarDocumentoPrivado(
                $solicitud,
                $estudiante,
                DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION,
                "comprobante_clinica_{$slug}.pdf"
            );
            $this->sincronizarHistorial($solicitud, [
                ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $estudiante, 'motivo' => null],
                ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordInformatica, 'motivo' => null],
                ['anterior' => Solicitud::ESTADO_EN_REVISION, 'nuevo' => Solicitud::ESTADO_APROBADA, 'autor' => $coordInformatica, 'motivo' => 'Inscripción en Clínica Tecnológica aprobada e integrada a equipo validado.'],
            ]);

            $this->vincularIntegranteGrupo($grupoPortal, $estudiante, $solicitud);
        }

        // Equipo 2 (T1 Técnico): 2 integrantes (cumple mínimo de 2 y deja 1 cupo libre hasta máx 3)
        $grupoMesaAyuda = GrupoTaller::updateOrCreate(
            ['nombre_grupo' => 'Clínica Tecnológica — Equipo Mesa de Ayuda TI', 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T1],
            [
                'min_integrantes' => GrupoTaller::MIN_INTEGRANTES,
                'max_integrantes' => GrupoTaller::MAX_INTEGRANTES,
                'estado_grupo' => GrupoTaller::ESTADO_EN_FORMACION,
            ]
        );

        $emailsEquipo2 = [
            'javiera.herrera@ipss.cl',
            'nicolas.perez@ipss.cl',
        ];

        foreach ($emailsEquipo2 as $email) {
            $estudiante = User::where('email', $email)->firstOrFail();
            $solicitud = Solicitud::updateOrCreate(
                ['estudiante_id' => $estudiante->id, 'anio' => 2026, 'trimestre' => Solicitud::TRIMESTRE_T1],
                [
                    'supervisor_id' => $supRedes->id,
                    'revisado_por' => $coordInformatica->id,
                    'modalidad' => Solicitud::MODALIDAD_CLINICA,
                    'estado' => Solicitud::ESTADO_EN_REVISION,
                    'empresa_nombre' => null,
                    'empresa_rut' => null,
                    'supervisor_empresa_nombre' => null,
                    'supervisor_empresa_email' => null,
                    'supervisor_empresa_telefono' => null,
                    'funciones_declaradas' => 'Automatización de diagnóstico y atención de tickets en Clínica Tecnológica IPSS.',
                    'horas_requeridas' => Solicitud::HORAS_CONVENCIONAL,
                    'seguro_escolar_emitido' => false,
                    'recordatorio_eva_enviado' => false,
                    'observacion_actual' => null,
                    'fecha_envio' => now()->subDays(2),
                    'fecha_resolucion' => null,
                ]
            );

            $slug = str_replace(['@ipss.cl', '.'], ['', '_'], $email);
            $this->registrarDocumentoPrivado(
                $solicitud,
                $estudiante,
                DocumentoSolicitud::TIPO_COMPROBANTE_INSCRIPCION,
                "comprobante_clinica_{$slug}.pdf"
            );
            $this->sincronizarHistorial($solicitud, [
                ['anterior' => null, 'nuevo' => Solicitud::ESTADO_ENVIADA, 'autor' => $estudiante, 'motivo' => null],
                ['anterior' => Solicitud::ESTADO_ENVIADA, 'nuevo' => Solicitud::ESTADO_EN_REVISION, 'autor' => $coordInformatica, 'motivo' => null],
            ]);

            $this->vincularIntegranteGrupo($grupoMesaAyuda, $estudiante, $solicitud);
        }
    }

    /**
     * Genera un archivo PDF semilla mínimo en el disco privado (storage/app/private)
     * y registra su metadato de forma idempotente.
     */
    private function registrarDocumentoPrivado(
        Solicitud $solicitud,
        User $autor,
        string $tipoDocumento,
        string $nombreOriginal
    ): DocumentoSolicitud {
        $rutaPrivada = "solicitudes/{$solicitud->anio}/{$solicitud->trimestre}/solicitud_{$solicitud->id}/{$tipoDocumento}.pdf";

        $contenidoPdfSemilla = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n"
            ."2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n"
            ."3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>endobj\n"
            ."xref\n0 4\n0000000000 65535 f \ntrailer<< /Root 1 0 R /Size 4 >>\nstartxref\n0\n%%EOF\n";

        Storage::disk(DocumentoSolicitud::DISCO_PRIVADO)->put($rutaPrivada, $contenidoPdfSemilla);

        return DocumentoSolicitud::updateOrCreate(
            [
                'solicitud_id' => $solicitud->id,
                'tipo_documento' => $tipoDocumento,
                'version' => 1,
            ],
            [
                'subido_por' => $autor->id,
                'nombre_original' => $nombreOriginal,
                'ruta_privada' => $rutaPrivada,
                'mime_type' => DocumentoSolicitud::MIME_PDF,
                'peso_kb' => 1,
            ]
        );
    }

    /**
     * Registra la secuencia histórica de estados evitando duplicados en ejecuciones repetidas.
     *
     * @param  list<array{anterior: ?string, nuevo: string, autor: User, motivo: ?string}>  $pasos
     */
    private function sincronizarHistorial(Solicitud $solicitud, array $pasos): void
    {
        if ($solicitud->historialEstados()->exists()) {
            return;
        }

        foreach ($pasos as $paso) {
            HistorialEstado::create([
                'solicitud_id' => $solicitud->id,
                'usuario_id' => $paso['autor']->id,
                'estado_anterior' => $paso['anterior'],
                'estado_nuevo' => $paso['nuevo'],
                'motivo_u_observacion' => $paso['motivo'],
            ]);
        }
    }

    private function vincularIntegranteGrupo(GrupoTaller $grupo, User $estudiante, Solicitud $solicitud): void
    {
        $yaVinculado = GrupoTallerUser::where('estudiante_id', $estudiante->id)
            ->where('solicitud_id', $solicitud->id)
            ->exists();

        if (! $yaVinculado) {
            GrupoTallerUser::create([
                'grupo_taller_id' => $grupo->id,
                'estudiante_id' => $estudiante->id,
                'solicitud_id' => $solicitud->id,
            ]);
        }
    }
}
