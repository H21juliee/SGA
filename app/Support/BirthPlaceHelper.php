<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Parish;

final class BirthPlaceHelper
{
    /**
     * Formatea el lugar de nacimiento completo en tiempo de lectura a partir de la parroquia y el detalle.
     */
    public static function format(?Parish $parish, ?string $detail): ?string
    {
        $cleanDetail = $detail !== null ? mb_strtoupper(trim($detail), 'UTF-8') : null;
        if ($cleanDetail === '') {
            $cleanDetail = null;
        }

        if (!$parish) {
            return $cleanDetail;
        }

        $parish->loadMissing('municipality.state');
        $parts = array_filter([
            $parish->municipality?->state?->name ? mb_strtoupper($parish->municipality->state->name, 'UTF-8') : null,
            $parish->municipality?->name ? mb_strtoupper($parish->municipality->name, 'UTF-8') : null,
            $parish->name ? mb_strtoupper($parish->name, 'UTF-8') : null,
        ]);

        if (empty($parts)) {
            return $cleanDetail;
        }

        $geo = implode(', ', $parts);
        return $cleanDetail ? "{$geo} — {$cleanDetail}" : $geo;
    }
}
