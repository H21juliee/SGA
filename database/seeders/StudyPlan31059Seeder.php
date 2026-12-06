<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\StudyPlan;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class StudyPlan31059Seeder extends Seeder
{
    public function run(): void
    {
        $plan = StudyPlan::updateOrCreate(
            ['code' => '31059'],
            [
                'name'        => 'Educación Media General',
                'resolution'  => 'Resolución N.° DM/033 — Gaceta Oficial N.° 41.221',
                'description' => 'Plan de Estudio oficial de Educación Media General (1.° a 5.° Año) con carga horaria normativa de 44h (1.°–2.°) y 46h (3.°–5.°).',
                'is_active'   => true,
            ]
        );

        // Reglas oficiales por nombre normalizado: [sort_order, affects_promotion, grading_type, horas por order_num]
        $rules = [
            'castellano' => [
                'order' => 1, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            'inglés y otras lenguas extranjeras' => [
                'order' => 2, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            'matemáticas' => [
                'order' => 3, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 4],
            ],
            'educación física' => [
                'order' => 4, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 6, 2 => 6, 3 => 6, 4 => 4, 5 => 4],
            ],
            'arte y patrimonio' => [
                'order' => 5, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 4, 2 => 4],
            ],
            'ciencias naturales' => [
                'order' => 6, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 6, 2 => 6],
            ],
            'física' => [
                'order' => 7, 'promotes' => true, 'type' => 'numeric',
                'hours' => [3 => 4, 4 => 4, 5 => 4],
            ],
            'química' => [
                'order' => 8, 'promotes' => true, 'type' => 'numeric',
                'hours' => [3 => 4, 4 => 4, 5 => 4],
            ],
            'biología' => [
                'order' => 9, 'promotes' => true, 'type' => 'numeric',
                'hours' => [3 => 4, 4 => 4, 5 => 4],
            ],
            'ciencias de la tierra' => [
                'order' => 10, 'promotes' => true, 'type' => 'numeric',
                'hours' => [5 => 4],
            ],
            'geografía, historia y ciudadanía' => [
                'order' => 11, 'promotes' => true, 'type' => 'numeric',
                'hours' => [1 => 6, 2 => 6, 3 => 6, 4 => 4, 5 => 4],
            ],
            'formación para la soberanía nacional' => [
                'order' => 12, 'promotes' => true, 'type' => 'numeric',
                'hours' => [4 => 4, 5 => 4],
            ],
            'orientación y convivencia' => [
                'order' => 13, 'promotes' => false, 'type' => 'qualitative',
                'hours' => [1 => 4, 2 => 4, 3 => 4, 4 => 4, 5 => 2],
            ],
            'grupos de creación, recreación y producción' => [
                'order' => 14, 'promotes' => false, 'type' => 'qualitative',
                'hours' => [1 => 6, 2 => 6, 3 => 6, 4 => 6, 5 => 4],
            ],
        ];

        $gradeLevels = GradeLevel::all()->keyBy('id');

        foreach (Subject::all() as $subject) {
            $key = mb_strtolower(trim($subject->name));
            $gradeOrder = (int) ($gradeLevels->get($subject->grade_level_id)?->order_num ?? 1);
            $rule = $rules[$key] ?? null;

            if ($rule) {
                $subject->update([
                    'study_plan_id'     => $plan->id,
                    'sort_order'        => $rule['order'],
                    'weekly_hours'      => $rule['hours'][$gradeOrder] ?? 4,
                    'affects_promotion' => $rule['promotes'],
                    'grading_type'      => $rule['type'],
                    'is_mandatory'      => true,
                ]);
            } elseif (!$subject->study_plan_id) {
                $subject->update([
                    'study_plan_id' => $plan->id,
                ]);
            }
        }

        SchoolYear::whereNull('study_plan_id')->update(['study_plan_id' => $plan->id]);
    }
}
