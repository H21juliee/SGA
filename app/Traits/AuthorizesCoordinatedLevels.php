<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\Section;
use App\Models\User;

trait AuthorizesCoordinatedLevels
{
    /**
     * Verifica que un Coordinador de Año tenga asignado el nivel académico de la sección.
     */
    protected function authorizeCoordinatedSection(?User $user, Section $section): void
    {
        if ($user && $user->isYearCoordinatorOnly()) {
            $allowedIds = $user->coordinatedGradeLevelIds((int) $section->school_year_id);
            if (!in_array((int) $section->grade_level_id, $allowedIds, true)) {
                abort(403, 'No tiene autorización para acceder a la información de este año académico.');
            }
        }
    }

    /**
     * Verifica que un Coordinador de Año tenga asignado el nivel académico indicado.
     */
    protected function authorizeCoordinatedGradeLevel(?User $user, int $gradeLevelId, ?int $schoolYearId = null): void
    {
        if ($user && $user->isYearCoordinatorOnly()) {
            $allowedIds = $user->coordinatedGradeLevelIds($schoolYearId);
            if (!in_array($gradeLevelId, $allowedIds, true)) {
                abort(403, 'No tiene autorización para acceder a la información de este año académico.');
            }
        }
    }
}
