<?php

namespace App\Services;

use App\Actions\Grades\CalculateAverageAction;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Lapse;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\SubjectDebt;
use App\Enums\EnrollmentType;
use Illuminate\Support\Facades\DB;

final class PromotionService
{
    private array $promoted = [];
    private array $promotedPending = [];
    private array $failed = [];
    private array $graduated = [];

    public function __construct(
        private CalculateAverageAction $calcAverage,
    ) {}

    /**
     * Ejecuta la promoción masiva para un año escolar.
     */
    public function promoteAll(SchoolYear $currentYear, SchoolYear $nextYear): array
    {
        $this->validatePreConditions($currentYear);

        $this->promoted = [];
        $this->promotedPending = [];
        $this->failed = [];
        $this->graduated = [];

        DB::beginTransaction();

        try {
            $enrollments = Enrollment::where('school_year_id', $currentYear->id)
                ->where('status', EnrollmentStatus::ACTIVE)
                ->with(['student', 'section.gradeLevel', 'grades'])
                ->get();

            foreach ($enrollments as $enrollment) {
                $this->processEnrollment($enrollment, $nextYear);
            }

            // Cerrar el año escolar actual
            $currentYear->update([
                'is_closed' => true,
                'is_active' => false,
            ]);

            // Activar el nuevo año
            $nextYear->update(['is_active' => true]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'promoted' => $this->promoted,
            'promoted_pending' => $this->promotedPending,
            'failed' => $this->failed,
            'graduated' => $this->graduated,
            'total_promoted' => count($this->promoted),
            'total_promoted_pending' => count($this->promotedPending),
            'total_failed' => count($this->failed),
            'total_graduated' => count($this->graduated),
            'total_processed' => count($this->promoted) + count($this->promotedPending) + count($this->failed) + count($this->graduated),
        ];
    }

    /**
     * Calcula el avance de carga de notas del año escolar según las materias del Pensum asignado.
     *
     * @return array<string, mixed>
     */
    public function getGradeCompletionSummary(SchoolYear $year): array
    {
        $year->loadMissing('lapses');
        $lapses = $year->lapses->sortBy('number')->values();

        $sections = Section::where('school_year_id', $year->id)
            ->with('gradeLevel:id,name,order_num')
            ->get()
            ->sortBy(fn (Section $s) => sprintf('%03d-%s', $s->gradeLevel?->order_num ?? 0, $s->name))
            ->values();

        $studentCountsBySection = DB::table('enrollments')
            ->where('school_year_id', $year->id)
            ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
            ->selectRaw('section_id, COUNT(*) as total')
            ->groupBy('section_id')
            ->pluck('total', 'section_id');

        $subjectsByGrade = Subject::query()
            ->when($year->study_plan_id, fn ($q) => $q->where('study_plan_id', $year->study_plan_id))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('grade_level_id');

        $gradeCounts = DB::table('grades')
            ->join('enrollments', 'enrollments.id', '=', 'grades.enrollment_id')
            ->where('enrollments.school_year_id', $year->id)
            ->where('enrollments.status', '!=', EnrollmentStatus::WITHDRAWN->value)
            ->whereNotNull('grades.score')
            ->selectRaw('enrollments.section_id, grades.subject_id, grades.lapse_id, COUNT(*) as total')
            ->groupBy('enrollments.section_id', 'grades.subject_id', 'grades.lapse_id')
            ->get()
            ->mapWithKeys(fn ($r) => ["{$r->section_id}|{$r->subject_id}|{$r->lapse_id}" => (int) $r->total]);

        $expected = 0;
        $loaded = 0;
        $missingItems = [];

        foreach ($sections as $section) {
            $stuCount = (int) ($studentCountsBySection[$section->id] ?? 0);
            if ($stuCount === 0) {
                continue;
            }

            $gradeSubjects = $subjectsByGrade->get($section->grade_level_id, collect());
            foreach ($gradeSubjects as $subject) {
                foreach ($lapses as $lapse) {
                    $key = "{$section->id}|{$subject->id}|{$lapse->id}";
                    $actual = min($stuCount, (int) ($gradeCounts[$key] ?? 0));

                    $expected += $stuCount;
                    $loaded += $actual;

                    if ($actual < $stuCount) {
                        $missingItems[] = [
                            'section_id'        => $section->id,
                            'section_name'      => $section->name,
                            'grade_level'       => $section->gradeLevel?->name ?? '—',
                            'subject_id'        => $subject->id,
                            'subject_name'      => $subject->name,
                            'lapse_id'          => $lapse->id,
                            'lapse_name'        => $lapse->name,
                            'loaded'            => $actual,
                            'expected'          => $stuCount,
                            'missing'           => $stuCount - $actual,
                            'is_creation_group' => str_contains(mb_strtolower($subject->name), 'grupos de creación'),
                        ];
                    }
                }
            }
        }

        return [
            'expected'      => $expected,
            'loaded'        => $loaded,
            'missing_count' => max(0, $expected - $loaded),
            'percentage'    => $expected > 0 ? round(($loaded / $expected) * 100, 1) : 100.0,
            'is_complete'   => $expected > 0 ? ($loaded >= $expected) : true,
            'missing_items' => $missingItems,
        ];
    }

    private function validatePreConditions(SchoolYear $current): void
    {
        if ($current->is_closed) {
            throw new \RuntimeException('Este año escolar ya fue cerrado.');
        }

        $openLapses = Lapse::where('school_year_id', $current->id)
            ->where('is_open', true)
            ->count();

        if ($openLapses > 0) {
            throw new \RuntimeException('Hay lapsos aún abiertos. Ciérrelos primero.');
        }

        $summary = $this->getGradeCompletionSummary($current);
        if (!$summary['is_complete']) {
            throw new \RuntimeException(
                "No se puede cerrar y promover el año escolar: faltan {$summary['missing_count']} calificación(es) por cargar en el pensum asignado."
            );
        }
    }

    private function processEnrollment(Enrollment $enrollment, SchoolYear $nextYear): void
    {
        $gradeLevel = $enrollment->section->gradeLevel;
        $failedSubjects = $this->calcAverage->getFailedSubjects($enrollment);
        $failedCount = $failedSubjects->count();

        if ($failedCount === 0) {
            $this->promoteStudent($enrollment, $gradeLevel, $nextYear);
        } elseif ($failedCount <= 2) {
            $this->promoteWithPending($enrollment, $gradeLevel, $nextYear, $failedSubjects);
        } else {
            $this->failStudentPartial($enrollment, $gradeLevel, $nextYear);
        }
    }

    private function promoteStudent(Enrollment $enrollment, GradeLevel $currentLevel, SchoolYear $nextYear): void
    {
        $enrollment->update(['status' => EnrollmentStatus::PROMOTED]);

        // Si es 5to año → graduado
        if ($currentLevel->isLast()) {
            $this->graduated[] = $enrollment->student_id;
            return;
        }

        $nextLevel = $currentLevel->next();

        // Buscar o crear sección equivalente (misma letra)
        $nextSection = Section::firstOrCreate(
            [
                'school_year_id' => $nextYear->id,
                'grade_level_id' => $nextLevel->id,
                'name' => $enrollment->section->name,
            ],
            [
                'capacity' => $enrollment->section->capacity,
            ]
        );

        Enrollment::create([
            'student_id' => $enrollment->student_id,
            'section_id' => $nextSection->id,
            'school_year_id' => $nextYear->id,
            'status' => EnrollmentStatus::ACTIVE,
            'enrolled_at' => $nextYear->start_date,
        ]);

        $this->promoted[] = $enrollment->student_id;
    }

    private function failStudentPartial(Enrollment $enrollment, GradeLevel $currentLevel, SchoolYear $nextYear): void
    {
        $enrollment->update(['status' => EnrollmentStatus::FAILED]);

        // Buscar o crear sección equivalente (misma letra)
        $sameSection = Section::firstOrCreate(
            [
                'school_year_id' => $nextYear->id,
                'grade_level_id' => $currentLevel->id,
                'name' => $enrollment->section->name,
            ],
            [
                'capacity' => $enrollment->section->capacity,
            ]
        );

        Enrollment::create([
            'student_id' => $enrollment->student_id,
            'section_id' => $sameSection->id,
            'school_year_id' => $nextYear->id,
            'status' => EnrollmentStatus::ACTIVE,
            'enrollment_type' => EnrollmentType::REPEATER,
            'enrolled_at' => $nextYear->start_date,
        ]);

        $this->failed[] = $enrollment->student_id;
    }

    private function promoteWithPending(Enrollment $enrollment, GradeLevel $currentLevel, SchoolYear $nextYear, \Illuminate\Support\Collection $failedSubjects): void
    {
        $enrollment->update(['status' => EnrollmentStatus::PROMOTED_PENDING]);

        // Si es 5to año, no puede haber materias pendientes para graduarse,
        // pero de requerirse, se trata igual o se agrega lógica especial.
        // Asumiendo que 5to año con pendientes NO se gradúa pero sí es "promovido con pendientes".
        if ($currentLevel->isLast()) {
            // Nota: Podríamos marcarlo como pendiente de graduación, pero por ahora
            // se inscribe en el mismo nivel como PENDING para resolver deudas.
            $nextLevel = $currentLevel;
        } else {
            $nextLevel = $currentLevel->next();
        }

        // Buscar o crear sección equivalente (misma letra)
        $nextSection = Section::firstOrCreate(
            [
                'school_year_id' => $nextYear->id,
                'grade_level_id' => $nextLevel->id,
                'name' => $enrollment->section->name,
            ],
            [
                'capacity' => $enrollment->section->capacity,
            ]
        );

        $newEnrollment = Enrollment::create([
            'student_id' => $enrollment->student_id,
            'section_id' => $nextSection->id,
            'school_year_id' => $nextYear->id,
            'status' => EnrollmentStatus::ACTIVE,
            'enrollment_type' => EnrollmentType::PENDING,
            'enrolled_at' => $nextYear->start_date,
        ]);

        // Registrar las materias pendientes
        foreach ($failedSubjects as $subject) {
            SubjectDebt::create([
                'student_id' => $enrollment->student_id,
                'subject_id' => $subject->id,
                'origin_school_year_id' => $enrollment->school_year_id,
                'origin_enrollment_id' => $enrollment->id,
                'status' => 'pending',
            ]);
        }

        $this->promotedPending[] = $enrollment->student_id;
    }
}
