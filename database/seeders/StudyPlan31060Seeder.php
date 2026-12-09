<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\StudyPlan;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class StudyPlan31060Seeder extends Seeder
{
    /**
     * Crea el Plan de Estudio 31060 (Mención Ciencia y Tecnología) en estado inactivo
     * junto con sus áreas de formación para 1.° a 5.° Año, sin modificar el plan 31059 vigente.
     */
    public function run(): void
    {
        $plan = StudyPlan::updateOrCreate(
            ['code' => '31060'],
            [
                'name'        => 'Educación Media General — Mención Ciencia y Tecnología',
                'resolution'  => 'Transformación Curricular MPPE — Mención Ciencia y Tecnología',
                'description' => 'Plan de Estudio 31060 orientado a Ciencia, Tecnología, Innovación y Producción (36h en 1.°–2.° y 40h en 3.°–5.°).',
                'is_active'   => false,
            ]
        );

        $curriculum = [
            [
                'code'     => 'LL',
                'name'     => 'Lengua y Literatura',
                'order'    => 1,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'ID',
                'name'     => 'Idiomas',
                'order'    => 2,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'MAT',
                'name'     => 'Matemática',
                'order'    => 3,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'EF',
                'name'     => 'Educación Física',
                'order'    => 4,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'BAT',
                'name'     => 'Biología, Ambiente y Tecnología',
                'order'    => 5,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'FIS',
                'name'     => 'Física',
                'order'    => 6,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 2, 2 => 2, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'QUI',
                'name'     => 'Química',
                'order'    => 7,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 2, 2 => 2, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'GHSN',
                'name'     => 'Geografía, Historia y Soberanía Nacional',
                'order'    => 8,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            [
                'code'     => 'ITP',
                'name'     => 'Innovación Tecnológica y Productiva',
                'order'    => 9,
                'promotes' => true,
                'type'     => 'numeric',
                'hours'    => [1 => 6, 2 => 6, 3 => 6, 4 => 6, 5 => 6],
            ],
            [
                'code'     => 'OV',
                'name'     => 'Orientación Vocacional',
                'order'    => 10,
                'promotes' => false,
                'type'     => 'qualitative',
                'hours'    => [1 => 2, 2 => 2, 3 => 2, 4 => 2, 5 => 2],
            ],
        ];

        $gradeLevels = GradeLevel::whereIn('order_num', [1, 2, 3, 4, 5])
            ->get()
            ->keyBy('order_num');

        foreach ($gradeLevels as $orderNum => $gradeLevel) {
            foreach ($curriculum as $area) {
                if (!isset($area['hours'][$orderNum])) {
                    continue;
                }

                Subject::updateOrCreate(
                    [
                        'study_plan_id'  => $plan->id,
                        'grade_level_id' => $gradeLevel->id,
                        'name'           => $area['name'],
                    ],
                    [
                        'code'              => "{$area['code']}-{$orderNum}",
                        'sort_order'        => $area['order'],
                        'weekly_hours'      => $area['hours'][$orderNum],
                        'affects_promotion' => $area['promotes'],
                        'grading_type'      => $area['type'],
                        'is_mandatory'      => true,
                    ]
                );
            }
        }
    }
}
