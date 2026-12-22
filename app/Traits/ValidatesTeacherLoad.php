<?php

namespace App\Traits;

use App\Models\AcademicLoad;
use App\Models\CreationGroup;
use Illuminate\Support\Facades\Auth;

trait ValidatesTeacherLoad
{
    /**
     * Verifica si el usuario actual tiene permiso para operar
     * sobre una sección y materia específicas.
     * 
     * Retorna true si tiene acceso (SuperAdmin/Admin o Docente asignado).
     * Lanza abort(403) si es un docente sin acceso.
     * 
     * @param int|string $sectionId
     * @param int|string $subjectId
     * @return bool
     */
    protected function authorizeLoad($sectionId, $subjectId, bool $requireTeacherForWrite = false): bool
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'No autorizado.');
        }

        $canManageAll = $user->hasAnyRole([
            'SuperAdmin',
            'Administrador',
            'Subdirector Académico',
            'Coordinador de Evaluación y Control de Estudios',
        ]);

        if ($user->hasRole('Docente') && !$canManageAll) {
            // En lectura, si también es Coordinador de Año, AuthorizeCoordinatedLevels valida su año.
            if (!$requireTeacherForWrite && $user->isYearCoordinatorOnly()) {
                return true;
            }

            $hasAccess = AcademicLoad::where('teacher_id', $user->id)
                ->where('section_id', $sectionId)
                ->where('subject_id', $subjectId)
                ->exists();

            if (!$hasAccess) {
                abort(403, 'No tienes carga académica asignada para esta sección y materia.');
            }
        }

        return true;
    }

    /**
     * Verifica acceso por carga regular de sección o por pertenencia a un Grupo de Creación del docente.
     */
    protected function authorizeEnrollmentLoad($enrollmentId, $subjectId, $sectionId, bool $requireTeacherForWrite = false): bool
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'No autorizado.');
        }

        $canManageAll = $user->hasAnyRole([
            'SuperAdmin',
            'Administrador',
            'Subdirector Académico',
            'Coordinador de Evaluación y Control de Estudios',
        ]);

        if ($user->hasRole('Docente') && !$canManageAll) {
            if (!$requireTeacherForWrite && $user->isYearCoordinatorOnly()) {
                return true;
            }

            $hasRegular = AcademicLoad::where('teacher_id', $user->id)
                ->where('section_id', $sectionId)
                ->where('subject_id', $subjectId)
                ->exists();

            if ($hasRegular) {
                return true;
            }

            $hasGroup = CreationGroup::where('teacher_id', $user->id)
                ->where('subject_id', $subjectId)
                ->whereHas('enrollments', fn ($q) => $q->where('enrollments.id', $enrollmentId))
                ->exists();

            if (!$hasGroup) {
                abort(403, 'No tienes carga académica ni grupo de creación asignado para este estudiante y materia.');
            }
        }

        return true;
    }
}
