<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->call(PermissionSeeder::class);

        // Eliminar permisos obsoletos si existen en BD
        Permission::whereIn('name', ['council.batch_update', 'enrollments.edit', 'reports.view', 'reports.generate', 'students.delete', 'attendance.lock'])
            ->where('guard_name', 'web')
            ->delete();

        // SuperAdmin (Administrador LEMBRA — acceso total al sistema, roles y auditoría)
        $superAdmin = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(Permission::all());

        // Eliminar el rol legacy "Administrador" si no tiene usuarios asignados
        Role::where('name', 'Administrador')
            ->where('guard_name', 'web')
            ->whereDoesntHave('users')
            ->delete();

        // Director (Máxima autoridad del plantel)
        $director = Role::firstOrCreate(['name' => 'Director', 'guard_name' => 'web']);
        $director->syncPermissions([
            'students.view', 'enrollments.view',
            'attendance.view', 'attendance.coordinate',
            'grades.view', 'revisions.view', 'council.view',
            'school_years.view', 'school_years.manage', 'school_years.toggle', 'school_years.toggle_lapse', 'school_years.promote',
            'sections.view', 'sections.manage',
            'subjects.view', 'academic_load.view',
            'reports.boletines', 'reports.sabanas', 'reports.students_list',
            'analytics.view', 'analytics.export',
            'users.view', 'users.manage', 'users.reset_password',
            'settings.manage',
        ]);

        // Subdirector Académico (Ámbito pedagógico, planificación curricular y supervisión evaluativa)
        $subdirectorAcademico = Role::firstOrCreate(['name' => 'Subdirector Académico', 'guard_name' => 'web']);
        $subdirectorAcademico->syncPermissions([
            'students.view', 'enrollments.view',
            'attendance.coordinate', 'attendance.unlock',
            'grades.view',
            'revisions.view',
            'council.view', 'council.manage',
            'school_years.view', 'school_years.toggle_lapse',
            'sections.view', 'sections.manage',
            'subjects.view', 'subjects.manage', 'pensum.manage',
            'academic_load.view', 'academic_load.manage', 'academic_load.assign',
            'creation_groups.view', 'creation_groups.manage', 'creation_groups.enroll', 'creation_groups.delete',
            'reports.boletines', 'reports.sabanas', 'reports.students_list',
            'analytics.view', 'analytics.export',
        ]);

        // Subdirector Administrativo (Matrícula, movimientos, expedientes y estadísticas)
        $subdirectorAdmin = Role::firstOrCreate(['name' => 'Subdirector Administrativo', 'guard_name' => 'web']);
        $subdirectorAdmin->syncPermissions([
            'students.view', 'students.create', 'students.edit',
            'enrollments.view', 'enrollments.create', 'enrollments.update_status', 'enrollments.transfer',
            'attendance.coordinate',
            'grades.view',
            'school_years.view', 'sections.view', 'subjects.view', 'academic_load.view',
            'reports.boletines', 'reports.sabanas', 'reports.students_list',
            'analytics.view', 'analytics.export',
        ]);

        // Coordinador de Evaluación y Control de Estudios (Operación técnica del departamento)
        $coordControlEstudios = Role::firstOrCreate(['name' => 'Coordinador de Evaluación y Control de Estudios', 'guard_name' => 'web']);
        $coordControlEstudios->syncPermissions([
            'students.view', 'students.edit', 'students.import', 'students.subject_debts',
            'enrollments.view',
            'attendance.coordinate',
            'grades.view', 'grades.edit',
            'revisions.view', 'revisions.edit',
            'council.view', 'council.manage',
            'school_years.view',
            'sections.view',
            'subjects.view',
            'academic_load.view',
            'creation_groups.view',
            'teachers.import',
            'reports.boletines', 'reports.sabanas', 'reports.students_list',
            'analytics.view', 'analytics.export',
            'users.view',
        ]);

        // Coordinador de Año (Seguimiento de matrícula, asistencia y rendimiento por nivel)
        $coordinador = Role::firstOrCreate(['name' => 'Coordinador de Año', 'guard_name' => 'web']);
        $coordinador->syncPermissions([
            'students.view', 'students.edit',
            'enrollments.view', 'enrollments.create', 'enrollments.delete', 'enrollments.update_status', 'enrollments.transfer',
            'sections.view', 'subjects.view', 'academic_load.view', 'creation_groups.view',
            'attendance.coordinate', 'attendance.unlock',
            'grades.view', 'revisions.view', 'council.view',
            'reports.sabanas', 'reports.students_list',
        ]);

        // Secretaria (Consulta general de información académica/estudiantil e impresión de nóminas)
        $secretaria = Role::firstOrCreate(['name' => 'Secretaria', 'guard_name' => 'web']);
        $secretaria->syncPermissions([
            'students.view',
            'enrollments.view',
            'attendance.coordinate',
            'grades.view', 'revisions.view', 'council.view',
            'school_years.view', 'sections.view', 'subjects.view', 'academic_load.view', 'creation_groups.view',
            'reports.students_list',
            'analytics.view',
        ]);

        // Docente (Foco en pase de lista, calificaciones y consulta de revisiones)
        $docente = Role::firstOrCreate(['name' => 'Docente', 'guard_name' => 'web']);
        $docente->syncPermissions([
            'attendance.view', 'attendance.manage',
            'grades.view', 'grades.edit',
            'revisions.view',
        ]);

        // Inscripción (Rol específico asignable para mesas/jornadas de inscripción)
        $inscripcion = Role::firstOrCreate(['name' => 'Inscripción', 'guard_name' => 'web']);
        $inscripcion->syncPermissions([
            'students.view', 'students.create', 'students.edit',
            'enrollments.view',
        ]);
    }
}