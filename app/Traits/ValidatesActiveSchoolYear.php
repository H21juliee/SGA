<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\SchoolYear;
use Illuminate\Http\Request;

trait ValidatesActiveSchoolYear
{
    /**
     * Verifica que el período escolar esté activo y no cerrado.
     * Retorna una respuesta de error si es histórico o cerrado, o null si es editable.
     */
    protected function ensureSchoolYearEditable(
        ?SchoolYear $schoolYear,
        Request $request,
        string $message = 'No se pueden realizar modificaciones en un período escolar cerrado o histórico.'
    ) {
        if ($schoolYear && $schoolYear->is_active && !$schoolYear->is_closed) {
            return null;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->withErrors(['message' => $message]);
    }
}
