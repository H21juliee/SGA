<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VenezuelaGeoSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/venezuela.json');
        if (!is_file($path)) {
            $this->command?->error("No se encontró el archivo {$path}");
            return;
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (!is_array($items)) {
            $this->command?->error('El archivo venezuela.json no tiene un formato JSON válido.');
            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::reconnect();
        }

        $now = now();

        // 1. Estados (upsert masivo por nombre único)
        $statesData = [];
        foreach ($items as $stateData) {
            $stateName = trim((string) ($stateData['estado'] ?? ''));
            if ($stateName === '') {
                continue;
            }

            $statesData[$stateName] = [
                'name'       => $stateName,
                'iso_code'   => $stateData['iso_31662'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk(array_values($statesData), 500) as $chunk) {
            State::upsert($chunk, ['name'], ['iso_code', 'updated_at']);
        }

        $stateIdsByName = State::pluck('id', 'name')->all();

        // 2. Municipios (insertOrIgnore masivo por índice único [state_id, name])
        $municipalitiesData = [];
        foreach ($items as $stateData) {
            $stateName = trim((string) ($stateData['estado'] ?? ''));
            if ($stateName === '' || !isset($stateIdsByName[$stateName])) {
                continue;
            }

            $stateId = $stateIdsByName[$stateName];

            foreach (($stateData['municipios'] ?? []) as $munData) {
                $munName = trim((string) ($munData['municipio'] ?? ''));
                if ($munName === '') {
                    continue;
                }

                $key = $stateId . '|' . $munName;
                $municipalitiesData[$key] = [
                    'state_id'   => $stateId,
                    'name'       => $munName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk(array_values($municipalitiesData), 500) as $chunk) {
            Municipality::insertOrIgnore($chunk);
        }

        $municipalityIdsByKey = Municipality::query()
            ->get(['id', 'state_id', 'name'])
            ->mapWithKeys(fn (Municipality $m): array => [($m->state_id . '|' . $m->name) => $m->id])
            ->all();

        // 3. Parroquias (insertOrIgnore masivo por índice único [municipality_id, name])
        $parishesData = [];
        foreach ($items as $stateData) {
            $stateName = trim((string) ($stateData['estado'] ?? ''));
            if ($stateName === '' || !isset($stateIdsByName[$stateName])) {
                continue;
            }

            $stateId = $stateIdsByName[$stateName];

            foreach (($stateData['municipios'] ?? []) as $munData) {
                $munName = trim((string) ($munData['municipio'] ?? ''));
                $munKey = $stateId . '|' . $munName;
                if ($munName === '' || !isset($municipalityIdsByKey[$munKey])) {
                    continue;
                }

                $municipalityId = $municipalityIdsByKey[$munKey];

                foreach (($munData['parroquias'] ?? []) as $parishName) {
                    $pName = trim((string) $parishName);
                    if ($pName === '') {
                        continue;
                    }

                    $pKey = $municipalityId . '|' . $pName;
                    $parishesData[$pKey] = [
                        'municipality_id' => $municipalityId,
                        'name'            => $pName,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ];
                }
            }
        }

        foreach (array_chunk(array_values($parishesData), 500) as $chunk) {
            Parish::insertOrIgnore($chunk);
        }
    }
}
