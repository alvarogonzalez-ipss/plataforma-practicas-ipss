<?php

namespace Database\Seeders;

use App\Models\User;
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
                'rut' => '15.234.567-8',
                'name' => 'Administrador Plataforma IPSS',
                'email' => 'admin.practicas@ipss.cl',
                'rol' => User::ROL_ADMIN,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-admin-001',
            ],

            // Coordinadores de Prácticas
            [
                'rut' => '16.345.678-5',
                'name' => 'Carolina Méndez Torres',
                'email' => 'coordinador.informatica@ipss.cl',
                'rol' => User::ROL_COORDINADOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-coord-001',
            ],
            [
                'rut' => '14.876.543-2',
                'name' => 'Rodrigo Fuentes Alarcón',
                'email' => 'coordinador.negocios@ipss.cl',
                'rol' => User::ROL_COORDINADOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-coord-002',
            ],

            // Docentes Supervisores
            [
                'rut' => '17.456.789-3',
                'name' => 'Patricio Vergara Bustos',
                'email' => 'supervisor.informatica@ipss.cl',
                'rol' => User::ROL_SUPERVISOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-sup-001',
            ],
            [
                'rut' => '18.567.890-K',
                'name' => 'Daniela Riquelme Lagos',
                'email' => 'supervisor.redes@ipss.cl',
                'rol' => User::ROL_SUPERVISOR,
                'carrera' => null,
                'nivel_formativo' => null,
                'microsoft_id' => 'ms365-sup-002',
            ],

            // Estudiantes — Práctica Convencional
            [
                'rut' => '20.111.222-3',
                'name' => 'Camila Muñoz Salazar',
                'email' => 'camila.munoz@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Programación y Análisis de Sistemas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-001',
            ],
            [
                'rut' => '21.222.333-4',
                'name' => 'Diego Soto Valenzuela',
                'email' => 'diego.soto@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-002',
            ],
            [
                'rut' => '20.333.444-5',
                'name' => 'Valentina Rojas Pizarro',
                'email' => 'valentina.rojas@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Administración de Empresas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-003',
            ],

            // Estudiantes — Convalidación
            [
                'rut' => '19.444.555-6',
                'name' => 'Matías Contreras Espinoza',
                'email' => 'matias.contreras@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-004',
            ],
            [
                'rut' => '19.555.666-7',
                'name' => 'Francisca Silva Tapia',
                'email' => 'francisca.silva@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Administración',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-005',
            ],

            // Estudiantes — Clínica Tecnológica (Equipo 1: 3 integrantes en T3 Ingeniería)
            [
                'rut' => '21.666.777-8',
                'name' => 'Sebastián Morales Aravena',
                'email' => 'sebastian.morales@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-006',
            ],
            [
                'rut' => '21.777.888-9',
                'name' => 'Catalina Castro Garrido',
                'email' => 'catalina.castro@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Informática',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-007',
            ],
            [
                'rut' => '21.888.999-0',
                'name' => 'Benjamín Vargas Figueroa',
                'email' => 'benjamin.vargas@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Ingeniería en Ciberseguridad',
                'nivel_formativo' => User::NIVEL_INGENIERIA,
                'microsoft_id' => 'ms365-est-008',
            ],

            // Estudiantes — Clínica Tecnológica (Equipo 2: 2 integrantes en T1 Técnico, 1 cupo libre)
            [
                'rut' => '22.123.456-7',
                'name' => 'Javiera Herrera Sepúlveda',
                'email' => 'javiera.herrera@ipss.cl',
                'rol' => User::ROL_ESTUDIANTE,
                'carrera' => 'Técnico en Programación y Análisis de Sistemas',
                'nivel_formativo' => User::NIVEL_TECNICO,
                'microsoft_id' => 'ms365-est-009',
            ],
            [
                'rut' => '22.234.567-8',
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
