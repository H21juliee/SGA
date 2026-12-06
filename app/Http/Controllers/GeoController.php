<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use Illuminate\Http\JsonResponse;

class GeoController extends Controller
{
    public function states(): JsonResponse
    {
        return response()->json([
            'states' => State::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function municipalities(State $state): JsonResponse
    {
        return response()->json([
            'municipalities' => $state->municipalities()->get(['id', 'state_id', 'name']),
        ]);
    }

    public function parishes(Municipality $municipality): JsonResponse
    {
        return response()->json([
            'parishes' => $municipality->parishes()->get(['id', 'municipality_id', 'name']),
        ]);
    }

    public function parish(Parish $parish): JsonResponse
    {
        $parish->load('municipality:id,state_id,name');

        return response()->json([
            'parish_id'       => $parish->id,
            'municipality_id' => $parish->municipality_id,
            'state_id'        => $parish->municipality?->state_id,
        ]);
    }
}
