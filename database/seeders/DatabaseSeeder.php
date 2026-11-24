<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Pobla la base de datos con los perfiles institucionales IPSS, solicitudes por modalidad,
     * documentos privados de prueba y grupos de Taller de Integración.
     */
    public function run(): void
    {
        $this->call([
            UsersInstitucionalesSeeder::class,
            SolicitudesPracticasSeeder::class,
        ]);
    }
}
