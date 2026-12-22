<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            GradeLevelSeeder::class,
            SubjectSeeder::class,
            LargeDataSeeder::class,
            StudyPlan31059Seeder::class,
            VenezuelaGeoSeeder::class,
            CommunitySeeder::class,
        ]);

        // Crear SuperAdmin por defecto
        $admin = User::updateOrCreate(
            ['email' => 'admin@sge.test'],
            [
                'name' => 'Administrador LEMBRA',
                'password' => bcrypt('password'),
                'cedula' => 'V-00000000',
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
        $admin->assignRole('SuperAdmin');

        // Crear Director de prueba
        $director = User::updateOrCreate(
            ['email' => 'admin_secundario@sge.test'],
            [
                'name' => 'Director LEMBRA',
                'password' => bcrypt('password'),
                'cedula' => 'V-11111111',
                'is_active' => true,
            ]
        );
        $director->assignRole('Director');

        // Crear Docente de prueba
        $docente = User::updateOrCreate(
            ['email' => 'docente@sge.test'],
            [
                'name' => 'María Rodríguez',
                'password' => bcrypt('password'),
                'cedula' => 'V-12345678',
                'is_active' => true,
            ]
        );
        $docente->assignRole('Docente');

        // Crear Secretaria de prueba
        $secretaria = User::updateOrCreate(
            ['email' => 'secretaria@sge.test'],
            [
                'name' => 'Ana García',
                'password' => bcrypt('password'),
                'cedula' => 'V-87654321',
                'is_active' => true,
            ]
        );
        $secretaria->assignRole('Secretaria');
    }
}
