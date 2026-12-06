<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Community;
use App\Models\Parish;
use Illuminate\Database\Seeder;

class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $parishesByKey = Parish::query()
            ->with('municipality.state')
            ->whereHas('municipality.state', fn ($q) => $q->where('name', 'Mérida'))
            ->get()
            ->mapWithKeys(fn (Parish $p) => [
                $p->municipality->name . '|' . $p->name => $p->id,
            ]);

        // Mapa de comunidades, sectores y aldeas por Municipio|Parroquia (Estado Mérida)
        // Enfocado en Sucre y municipios cercanos / de mayor influencia
        $catalog = [
            // =========================================================================
            // 1. MUNICIPIO SUCRE (6 parroquias)
            // =========================================================================
            'Sucre|Lagunillas' => [
                'Casco Central',
                'Pueblo Viejo',
                'Agua de Urao',
                'Conjunto Residencial Urao',
                'La Alameda',
                'El Molino',
                'San Miguel',
                'La Hoyada',
                'La Calera',
                'Sector Belén',
                'La Punta',
                'La Trinidad',
                'Las Trincheras',
                'La Alegría',
                'La Huerta',
                'La Joya',
                'Los Araques',
                'Mucumbó',
                'Mucumí',
                'Quinanoque',
                'San Benito',
                'San Martín',
                'El Cardón',
                'Los Azules',
                'Llano Seco',
                'Loma de Corozo',
                'Loma de Piedra',
                'Los Curos',
            ],
            'Sucre|San Juan' => [
                'San Juan (Casco Central)',
                'Los Llanitos',
                'Los Caracoles',
                'Chichuy',
                'Mocoyón',
                'El Estanquillo',
                'Milla',
                'Los Azulitos',
                'Las Placitas',
            ],
            'Sucre|Chiguará' => [
                'Chiguará (Casco Central)',
                'Pueblo Quemado',
                'Bella Vista',
                'San Pedro',
                'Buruquel',
                'La Roncona',
                'El Verde',
                'El Rincón',
                'San Jacinto',
            ],
            'Sucre|Estánquez' => [
                'Estánquez (Casco Central)',
                'Las Labranzas',
                'Mocochopo',
                'La Aguada de León',
                'La Cuesta',
                'Quirora',
                'San Pablo',
                'San Antonio',
                'El Rincón',
                'El Filo',
                'Tusta',
                'El Hato',
                'Los Giros',
                'La Burrera',
            ],
            'Sucre|La Trampa' => [
                'La Trampa (Casco Central)',
                'La Trampa de Arriba',
                'La Trampa de Abajo',
                'Huerta del Pico',
            ],
            'Sucre|Pueblo Nuevo del Sur' => [
                'Pueblo Nuevo del Sur (Casco Central)',
                'Mutabute',
                'Mucusús',
                'La Quebrada',
                'El Salado',
                'La Horcaz',
                'El Guamo',
                'Macigual',
                'Las Moras',
                'El Tuco',
                'Jicacuy',
                'Los Amarillos',
            ],

            // =========================================================================
            // 2. MUNICIPIO LIBERTADOR (15 parroquias - Mérida)
            // =========================================================================
            'Libertador|Sagrario' => [
                'Casco Central de Mérida',
                'Plaza Bolívar / Catedral',
                'Viaducto Campo Elías',
            ],
            'Libertador|Milla' => [
                'La Hoyada de Milla',
                'Chorros de Milla',
                'Santa Rosa',
                'La Milagrosa',
                'Barrio Santa Ana',
                'Avenida Universidad',
            ],
            'Libertador|Antonio Spinetti Dini' => [
                'El Campito',
                'Las Tapias',
                'La Nonato',
                'Santa María',
                'Av. Los Próceres',
            ],
            'Libertador|El Llano' => [
                'El Llano',
                'Glorieta',
                'Av. Don Tulio Febres Cordero',
            ],
            'Libertador|Domingo Peña' => [
                'Campo de Oro',
                'El Aserradero',
                'San José',
            ],
            'Libertador|Juan Rodríguez Suárez' => [
                'La Parroquia (Casco)',
                'La Punta',
                'San Jacinto',
                'Las González',
            ],
            'Libertador|Arias' => [
                'Belén',
                'Urbanización Don Perucho',
                'Urbanización Carlos Gainza',
                'La Vega de San Antonio',
                'El Rincón de Lourdes',
                'El Arenal',
            ],
            'Libertador|Caracciolo Parra Pérez' => [
                'La Humboldt',
                'Av. Las Américas',
                'Terminal de Pasajeros',
            ],
            'Libertador|Mariano Picón Salas' => [
                'Canta Claro',
                'Santa Bárbara Oeste',
                'Los Pinos',
            ],
            'Libertador|Osuna Rodríguez' => [
                'Los Curos',
                'La Mata',
                'La Panamericana',
                'El Rincón',
                'El Llanito',
                'La Otra Banda',
            ],
            'Libertador|Lasso de la Vega' => [
                'La Pedregosa Norte',
                'La Pedregosa Sur',
                'Urbanización La Linda',
                'La Orqueta',
                'La Floresta',
                'Sai-Sai',
                'Las Ardillas',
            ],
            'Libertador|Jacinto Plaza' => [
                'El Chama',
                'San Rafael del Chama',
                'Mucujún',
                'Urbanización Las Delicias',
            ],
            'Libertador|Gonzalo Picón Febres' => [
                'El Valle',
                'La Culata',
                'San Javier del Valle',
            ],
            'Libertador|El Morro' => [
                'El Morro (Casco Central)',
                'Las Mercedes',
                'Cuesta del Macho',
            ],
            'Libertador|Los Nevados' => [
                'Los Nevados (Casco Central)',
                'Alto de Los Nevados',
                'El Cedro',
            ],

            // =========================================================================
            // 3. MUNICIPIO CAMPO ELÍAS (7 parroquias - Ejido)
            // =========================================================================
            'Campo Elías|Matriz' => [
                'Casco Central de Ejido',
                'Urb. José Adelmo Gutiérrez',
                'Los Guáimaros',
                'El Moral',
                'San Buenaventura',
                'El Palmo',
                'Bella Vista',
                'San Miguel',
                'Asoprieto',
                'Inrevi I y II',
                'Aguas Calientes',
                'El Chamicero',
                'San Martín',
                'San Isidro',
                'La Mesa del Tanque',
            ],
            'Campo Elías|Fernández Peña' => [
                'Fernández Peña (Casco)',
                'Sector Pozo Hondo',
                'Vega del Chama',
            ],
            'Campo Elías|Montalbán' => [
                'Montalbán (Casco)',
                'Sector Montalbán',
            ],
            'Campo Elías|La Mesa' => [
                'La Mesa de los Indios (Casco)',
                'Sectores Agrícolas de La Mesa',
            ],
            'Campo Elías|Jají' => [
                'Jají (Casco Colonial)',
                'Aldeas de Jají',
            ],
            'Campo Elías|Acequias' => [
                'Acequias (Casco)',
                'Aldeas de Acequias',
            ],
            'Campo Elías|San José del Sur' => [
                'San José del Sur (Casco)',
                'Aldeas de San José del Sur',
            ],

            // =========================================================================
            // 4. MUNICIPIO ANTONIO PINTO SALINAS (3 parroquias)
            // =========================================================================
            'Antonio Pinto Salinas|Santa Cruz de Mora' => [
                'Santa Cruz de Mora (Centro)',
                'Mocotíes',
                'La Parada',
                'La Panueleta',
                'El Portón',
                'Los Ranchos',
                'La Aguada',
                'Cuesta de Pernía',
                'Santa Marta',
                'Guayabal',
                'El Castillo',
                'San Isidro',
                'Paiva',
                'La Macana',
                'Quebraditas',
                'El Bordo',
                'La Asunción',
                'Monte Frío',
                'Paramito',
                'Quebrada Negra',
            ],
            'Antonio Pinto Salinas|Mesa Bolívar' => [
                'Mesa Bolívar (Casco Central)',
                'Los Algarrobos de Mesa Bolívar',
            ],
            'Antonio Pinto Salinas|Mesa de Las Palmas' => [
                'Mesa de Las Palmas (Casco Central)',
            ],

            // =========================================================================
            // 5. MUNICIPIO ANDRÉS BELLO (1 parroquia)
            // =========================================================================
            'Andrés Bello|La Azulita' => [
                'La Azulita (Centro)',
                'Mirabel',
                'La Don Juana',
                'La Cuchilla',
                'San Francisco',
                'El Rincón',
                'Los Giros',
                'Masapón',
            ],

            // =========================================================================
            // 6. MUNICIPIO TOVAR (4 parroquias)
            // =========================================================================
            'Tovar|Tovar' => [
                'Centro de Tovar',
                'El Peñón',
                'Mesa Larga',
                'La Angostura',
            ],
            'Tovar|El Llano' => [
                'El Llano de Tovar',
                'El Potrero',
            ],
            'Tovar|El Amparo' => [
                'El Amparo (Casco Central)',
            ],
            'Tovar|San Francisco' => [
                'San Francisco (Casco Central)',
                'El Guayabal',
                'San Pedro',
            ],

            // =========================================================================
            // 7. MUNICIPIO ALBERTO ADRIANI (7 parroquias - El Vigía)
            // =========================================================================
            'Alberto Adriani|Presidente Betancourt' => [
                'Centro de El Vigía',
                'San Isidro',
                'Av. Bolívar',
            ],
            'Alberto Adriani|Presidente Páez' => [
                'Urbanización Páez',
                'Urbanización La Inmaculada',
            ],
            'Alberto Adriani|Presidente Rómulo Gallegos' => [
                'Caño Arenoso',
                'Urbanización Primero de Mayo',
            ],
            'Alberto Adriani|Pulido Méndez' => [
                'La Blanca',
                'La Blanca Derecha',
                'La Blanca Izquierda',
            ],
            'Alberto Adriani|Gabriel Picón González' => [
                'La Palmita',
            ],
            'Alberto Adriani|Héctor Amable Mora' => [
                'Mucujepe',
            ],
            'Alberto Adriani|José Nucete Sardi' => [
                'Los Naranjos',
            ],
        ];

        $lagunillasId = $parishesByKey->get('Sucre|Lagunillas');
        $sanJuanId = $parishesByKey->get('Sucre|San Juan');

        // Reubicar comunidades que anteriormente se sembraron bajo Lagunillas pero pertenecen a San Juan (solo si no tienen estudiantes asignados)
        if ($lagunillasId && $sanJuanId) {
            foreach (['Los Llanitos', 'Mocoyón', 'San Juan'] as $legacyName) {
                $legacy = Community::where('parish_id', $lagunillasId)->where('name', $legacyName)->first();
                if ($legacy && $legacy->students()->count() === 0) {
                    if ($legacyName === 'San Juan') {
                        $legacy->update(['parish_id' => $sanJuanId, 'name' => 'San Juan (Casco Central)']);
                    } else {
                        $legacy->update(['parish_id' => $sanJuanId]);
                    }
                }
            }
        }

        foreach ($catalog as $key => $names) {
            $parishId = $parishesByKey->get($key);
            if (!$parishId) {
                continue;
            }

            foreach ($names as $name) {
                // Si existía sin parroquia (de versiones previas), asignarla en lugar de duplicar
                $existing = Community::where('name', $name)
                    ->where(fn ($q) => $q->where('parish_id', $parishId)->orWhereNull('parish_id'))
                    ->first();

                if ($existing) {
                    $existing->update([
                        'parish_id' => $parishId,
                        'is_active' => true,
                    ]);
                } else {
                    Community::create([
                        'parish_id' => $parishId,
                        'name'      => $name,
                        'is_active' => true,
                    ]);
                }
            }
        }

        // Opción general disponible para cualquier parroquia
        Community::updateOrCreate(
            ['parish_id' => null, 'name' => 'Otra Comunidad / Sector'],
            ['is_active' => true]
        );
    }
}
