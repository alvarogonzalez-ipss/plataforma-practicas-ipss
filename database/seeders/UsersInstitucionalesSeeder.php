<?php

namespace Database\Seeders;

use App\Models\User;
use App\Rules\RutChileno;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersInstitucionalesSeeder extends Seeder
{
    /**
     * Crea las cuentas institucionales IPSS por rol (Admin, Coordinadores, Supervisores y Estudiantes).
     * Idempotente mediante updateOrCreate por correo institucional (@ipss.cl).
     */
    public function run(): void
    {
        $passwordLocal = Hash::make('password');

        $usuarios = [
            // Administrador General
            [
                'rut' => RutChileno::formatear(15234567),
                'name' => 'Administrador Plataforma IPSS',
                'email' => 'admin.practicas@ipss.cl',
                'rol' => User::ROL_ADMIN,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-admin-001',
            ],

            // Coordinadores de Prácticas
            [
                'rut' => RutChileno::formatear(16345678),
                'name' => 'Carolina Méndez Torres',
                'email' => 'coordinador.informatica@ipss.cl',
                'rol' => User::ROL_COORDINADOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-coord-001',
            ],
            [
                'rut' => RutChileno::formatear(14876543),
                'name' => 'Rodrigo Fuentes Alarcón',
                'email' => 'coordinador.negocios@ipss.cl',
                'rol' => User::ROL_COORDINADOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-coord-002',
            ],

            // Docentes Supervisores
            [
                'rut' => RutChileno::formatear(17456789),
                'name' => 'Patricio Vergara Bustos',
                'email' => 'supervisor.informatica@ipss.cl',
                'rol' => User::ROL_SUPERVISOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-sup-001',
            ],
            [
                'rut' => RutChileno::formatear(18567890),
                'name' => 'Daniela Riquelme Lagos',
                'email' => 'supervisor.redes@ipss.cl',
                'rol' => User::ROL_SUPERVISOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-sup-002',
            ],

            // Estudiantes — Práctica Convencional
            [
                'rut' => RutChileno::formatear(20111222),
                'name' => 'Camila Muñoz Salazar',
                'email' => 'camila.munoz@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Programación y Análisis de Sistemas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-001',
            ],
            [
                'rut' => RutChileno::formatear(21222333),
                'name' => 'Diego Soto Valenzuela',
                'email' => 'diego.soto@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-002',
            ],
            [
                'rut' => RutChileno::formatear(20333444),
                'name' => 'Valentina Rojas Pizarro',
                'email' => 'valentina.rojas@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Administración de Empresas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-003',
            ],

            // Estudiantes — Convalidación
            [
                'rut' => RutChileno::formatear(19444555),
                'name' => 'Matías Contreras Espinoza',
                'email' => 'matias.contreras@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-004',
            ],
            [
                'rut' => RutChileno::formatear(19555666),
                'name' => 'Francisca Silva Tapia',
                'email' => 'francisca.silva@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Administración',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-005',
            ],

            // Estudiantes — Clínica Tecnológica (Equipo 1: 3 integrantes en T3 Ingeniería)
            [
                'rut' => RutChileno::formatear(21666777),
                'name' => 'Sebastián Morales Aravena',
                'email' => 'sebastian.morales@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-006',
            ],
            [
                'rut' => RutChileno::formatear(21777888),
                'name' => 'Catalina Castro Garrido',
                'email' => 'catalina.castro@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-007',
            ],
            [
                'rut' => RutChileno::formatear(21888999),
                'name' => 'Benjamín Vargas Figueroa',
                'email' => 'benjamin.vargas@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Ciberseguridad',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-008',
            ],

            // Estudiantes — Clínica Tecnológica (Equipo 2: 2 integrantes en T1 Técnico, 1 cupo libre)
            [
                'rut' => RutChileno::formatear(22123456),
                'name' => 'Javiera Herrera Sepúlveda',
                'email' => 'javiera.herrera@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Programación y Análisis de Sistemas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-009',
            ],
            [
                'rut' => RutChileno::formatear(22234567),
                'name' => 'Nicolás Pérez Carrasco',
                'email' => 'nicolas.perez@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Conectividad y Redes',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-010',
            ],
        ];

        foreach ($usuarios as $datos) {
            User::updateOrCreate(
                ['email' => $datos['email']],
                array_merge($datos, [
                    'password' => $passwordLocal,
                    'email_verified_at' => now(),
                    'activo' => true,
                ])
            );
        }
    }
}
