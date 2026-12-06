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

        DB::transaction(function () use ($items): void {
            foreach ($items as $stateData) {
                $stateName = trim((string) ($stateData['estado'] ?? ''));
                if ($stateName === '') {
                    continue;
                }

                $state = State::updateOrCreate(
                    ['name' => $stateName],
                    ['iso_code' => $stateData['iso_31662'] ?? null]
                );

                foreach (($stateData['municipios'] ?? []) as $munData) {
                    $munName = trim((string) ($munData['municipio'] ?? ''));
                    if ($munName === '') {
                        continue;
                    }

                    $municipality = Municipality::firstOrCreate([
                        'state_id' => $state->id,
                        'name'     => $munName,
                    ]);

                    foreach (($munData['parroquias'] ?? []) as $parishName) {
                        $pName = trim((string) $parishName);
                        if ($pName === '') {
                            continue;
                        }

                        Parish::firstOrCreate([
                            'municipality_id' => $municipality->id,
                            'name'            => $pName,
                        ]);
                    }
                }
            }
        });
    }
}
