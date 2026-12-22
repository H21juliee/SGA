<?php

namespace App\Http\Controllers;

use App\Actions\Grades\CalculateAverageAction;
use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Section;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    private function authorizeCoordinatorSection(Request $request, Section $section): void
    {
        $user = $request->user();
        if ($user && $user->isYearCoordinatorOnly()) {
            $allowedIds = $user->coordinatedGradeLevelIds((int) $section->school_year_id);
            if (!in_array((int) $section->grade_level_id, $allowedIds, true)) {
                abort(403, 'No tienes permiso para acceder a documentos de este año académico.');
            }
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user && $user->hasAnyPermission(['reports.boletines', 'reports.sabanas', 'reports.students_list']),
            403
        );

        $isYearCoord = $user->isYearCoordinatorOnly();
        if ($isYearCoord) {
            $selectedYear = SchoolYear::active()->with('lapses')->first();
            $schoolYears = $selectedYear ? collect([$selectedYear]) : collect();
        } else {
            $schoolYears = SchoolYear::orderBy('start_date', 'desc')->get();
            $selectedYearId = $request->input('school_year_id')
                ?? SchoolYear::active()->value('id')
                ?? $schoolYears->first()?->id;
            $selectedYear = $selectedYearId ? SchoolYear::with('lapses')->find($selectedYearId) : null;
        }

        $gradeLevelId = $request->input('grade_level_id');
        $sectionId = $request->input('section_id');

        $sections = [];
        $enrollments = [];
        $levels = [];

        if ($selectedYear) {
            $allowedGradeIds = $isYearCoord
                ? $user->coordinatedGradeLevelIds((int) $selectedYear->id)
                : null;

            $levels = \App\Models\GradeLevel::query()
                ->when($isYearCoord, fn ($q) => $q->whereIn('id', $allowedGradeIds))
                ->orderBy('order_num')
                ->get();

            $sectionsQuery = Section::where('school_year_id', $selectedYear->id)
                ->with('gradeLevel')
                ->join('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
                ->select('sections.*')
                ->orderBy('grade_levels.order_num')
                ->orderBy('sections.name');

            if ($isYearCoord) {
                $sectionsQuery->whereIn('sections.grade_level_id', $allowedGradeIds);
            }

            if ($gradeLevelId) {
                $sectionsQuery->where('grade_level_id', $gradeLevelId);
            }

            $sections = $sectionsQuery->get();

            if ($sectionId) {
                abort_unless($user->can('reports.boletines'), 403);
                $targetSection = Section::findOrFail($sectionId);
                $this->authorizeCoordinatorSection($request, $targetSection);

                $enrollments = Enrollment::where('section_id', $sectionId)
                    ->with('student')
                    ->get();
            }
        }

        return Inertia::render('Reports/Index', [
            'sections' => $sections,
            'schoolYears' => $schoolYears,
            'selectedYear' => $selectedYear,
            'activeYear' => $selectedYear,
            'isCoordinator' => $isYearCoord,
            'levels' => $levels,
            'enrollments' => $enrollments,
            'filters' => [
                'school_year_id' => $selectedYear?->id,
                'grade_level_id' => $gradeLevelId,
                'section_id' => $sectionId,
            ],
        ]);
    }

    /**
     * Generate PDF with official Nómina format for a given year and section.
     */
    public function printStudents(Request $request, $yearId, $sectionId)
    {
        abort_unless($request->user()?->can('reports.students_list'), 403);

        $year = SchoolYear::with('studyPlan')->findOrFail($yearId);
        $section = Section::with('gradeLevel')->findOrFail($sectionId);
        $this->authorizeCoordinatorSection($request, $section);

        $settings = \App\Models\SchoolSetting::allAsArray();

        $students = Enrollment::where('school_year_id', $yearId)
            ->where('section_id', $sectionId)
            ->where('status', 'active')
            ->with('student')
            ->get()
            ->pluck('student')
            ->filter()
            ->sortBy(function ($student) {
                $digits = preg_replace('/\D+/', '', (string) ($student->cedula ?? ''));
                return [
                    $digits !== '' ? (int) $digits : PHP_INT_MAX,
                    (string) ($student->cedula ?? ''),
                ];
            })
            ->values();

        $maleCount = $students->filter(fn ($s) => in_array(strtoupper((string) ($s->gender ?? '')), ['M', 'MASCULINO'], true))->count();
        $femaleCount = $students->filter(fn ($s) => in_array(strtoupper((string) ($s->gender ?? '')), ['F', 'FEMENINO'], true))->count();

        $pdf = Pdf::loadView('pdf.students_list', [
            'year'        => $year,
            'section'     => $section,
            'students'    => $students,
            'settings'    => $settings,
            'maleCount'   => $maleCount,
            'femaleCount' => $femaleCount,
        ])->setPaper('letter', 'landscape');

        $fileName = sprintf('Nomina_%s_%s_%s.pdf', $year->name, $section->gradeLevel->name, $section->name);
        return $pdf->download($fileName);
    }

    
    public function printSabana(Request $request, $sectionId, $lapseId)
    {
        abort_unless($request->user()?->can('reports.sabanas'), 403);

        $section = Section::with('gradeLevel.subjects', 'schoolYear.lapses')->findOrFail($sectionId);
        $this->authorizeCoordinatorSection($request, $section);
        $lapse = \App\Models\Lapse::findOrFail($lapseId);
        $studyPlanId = $section->schoolYear?->study_plan_id;
        $subjects = $section->gradeLevel->subjects
            ->when($studyPlanId, fn ($col) => $col->where('study_plan_id', $studyPlanId))
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
            ->values();

        $relevantLapses = ($section->schoolYear?->lapses ?? collect([$lapse]))
            ->where('number', '<=', $lapse->number)
            ->sortBy('number')
            ->values();
        $relevantLapseIds = $relevantLapses->pluck('id')->toArray();

        // Obtener los estudiantes inscritos en la sección (excluyendo retirados)
        $enrollments = Enrollment::where('section_id', $sectionId)
            ->whereNotIn('status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->with(['student', 'grades' => function ($query) use ($relevantLapseIds) {
                $query->whereIn('lapse_id', $relevantLapseIds);
            }])
            ->get()
            ->sortBy(function ($enrollment) {
                $ced = trim((string) ($enrollment->student->cedula ?? ''));
                if ($ced === '') {
                    return [1, PHP_INT_MAX, ''];
                }
                $digits = preg_replace('/\D+/', '', $ced);
                return [0, $digits !== '' ? (int) $digits : PHP_INT_MAX, $ced];
            })
            ->values();

        $settings = \App\Models\SchoolSetting::allAsArray();

        $pdf = Pdf::loadView('pdf.sabana', [
            'section'        => $section,
            'lapse'          => $lapse,
            'relevantLapses' => $relevantLapses,
            'subjects'       => $subjects,
            'enrollments'    => $enrollments,
            'settings'       => $settings,
        ])->setPaper('legal', 'landscape');

        $safeYear = str_replace(['/', '\\', ' '], '-', $section->schoolYear?->name ?? '');
        $safeGrade = str_replace(['/', '\\', ' '], '_', $section->gradeLevel?->name ?? '');
        $safeSection = str_replace(['/', '\\', ' '], '_', $section->name ?? '');
        $fileName = sprintf('Sabana_%s_%s_%s_Lapso%d.pdf', $safeYear, $safeGrade, $safeSection, $lapse->number);

        return $pdf->download($fileName);
    }
    
    public function downloadReportCard(Request $request, Enrollment $enrollment, CalculateAverageAction $calcAverage)
    {
        Gate::authorize('reports.boletines');
        $bulletinData = $this->getBulletinData($enrollment, $calcAverage);
        $settings = \App\Models\SchoolSetting::allAsArray();

        $pdf = Pdf::loadView('pdf.report_card', [
            'bulletins' => [$bulletinData],
            'settings' => $settings,
        ])->setPaper('letter', 'portrait');

        return $pdf->download("Boleta_{$enrollment->student->cedula}_{$enrollment->schoolYear->name}.pdf");
    }

    public function downloadBatchReportCards(Request $request, Section $section, CalculateAverageAction $calcAverage)
    {
        Gate::authorize('reports.boletines');
        
        $enrollments = Enrollment::where('section_id', $section->id)
            ->whereNotIn('status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->with(['student'])
            ->get()
            ->sortBy([['student.last_name', 'asc'], ['student.first_name', 'asc']])
            ->values();

        $bulletins = [];
        foreach ($enrollments as $enrollment) {
            $bulletins[] = $this->getBulletinData($enrollment, $calcAverage);
        }

        $settings = \App\Models\SchoolSetting::allAsArray();

        $pdf = Pdf::loadView('pdf.report_card', [
            'bulletins' => $bulletins,
            'settings' => $settings,
        ])->setPaper('letter', 'portrait');

        $fileName = sprintf('Boletas_Masivas_%s_%s.pdf', $section->gradeLevel->name, $section->name);
        return $pdf->download($fileName);
    }

    private function getBulletinData(Enrollment $enrollment, CalculateAverageAction $calcAverage)
    {
        $enrollment->load([
            'student',
            'section.gradeLevel.subjects',
            'schoolYear.lapses',
            'grades.lapse',
            'grades.subject',
            'attendances',
            'revisionGrades',
        ]);

        $lapses   = $enrollment->schoolYear->lapses->sortBy('order_num')->values();
        $studyPlanId = $enrollment->schoolYear?->study_plan_id;
        $subjects = $enrollment->section->gradeLevel->subjects
            ->when($studyPlanId, fn ($col) => $col->where('study_plan_id', $studyPlanId))
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
            ->values();

        // Separar materias numéricas de cualitativas
        $numericSubjects     = $subjects->filter(fn($s) => $s->grading_type !== 'qualitative');
        $qualitativeSubjects = $subjects->filter(fn($s) => $s->grading_type === 'qualitative');

        // Construir la matriz de notas por materia/lapso
        $gradesMatrix = [];
        foreach ($numericSubjects as $subject) {
            $row = [];
            foreach ($lapses as $lapse) {
                $grade = $enrollment->grades
                    ->where('subject_id', $subject->id)
                    ->where('lapse_id', $lapse->id)
                    ->first();
                $row[$lapse->id] = $grade ? [
                    'score'              => (float) $grade->score,
                    'council_adjustment' => (int) $grade->council_adjustment,
                    'definitive'         => $grade->definitive,
                ] : null;
            }
            // Nota final de la materia (promedio de definitivas de cada lapso)
            $definitives = collect($row)->filter()->pluck('definitive');
            $finalGrade  = $definitives->isNotEmpty() ? round($definitives->avg(), 2) : null;

            // Nota de revisión si existe
            $revision = $enrollment->revisionGrades
                ->where('subject_id', $subject->id)
                ->first();

            $gradesMatrix[$subject->id] = [
                'lapses'     => $row,
                'final'      => $finalGrade,
                'revision'   => $revision ? (float) $revision->score : null,
                'is_pending' => $finalGrade !== null && $finalGrade < 9.5 && (!$revision || $revision->score < 9.5),
            ];
        }

        // Notas cualitativas: promedia notas numéricas de los lapsos y convierte a literal A–E
        $qualitativeGrades = [];
        foreach ($qualitativeSubjects as $subject) {
            $scores = $enrollment->grades
                ->where('subject_id', $subject->id)
                ->pluck('score')
                ->filter(fn ($s) => $s !== null && is_numeric($s))
                ->map(fn ($s) => (float) $s);

            if ($scores->isNotEmpty()) {
                $avg = (int) round($scores->avg());
                $qualitativeGrades[$subject->id] = match (true) {
                    $avg >= 19 => 'A',
                    $avg >= 16 => 'B',
                    $avg >= 13 => 'C',
                    $avg >= 10 => 'D',
                    default    => 'E',
                };
            } else {
                $lastGrade = $enrollment->grades
                    ->where('subject_id', $subject->id)
                    ->sortByDesc('lapse_id')
                    ->first();
                $qualitativeGrades[$subject->id] = $lastGrade?->score ?? '—';
            }
        }

        // Inasistencias totales (lapses no tienen rango de fechas definido)
        $absencesByLapse = [];
        foreach ($lapses as $lapse) {
            $absencesByLapse[$lapse->id] = '—';
        }
        $totalAbsences = $enrollment->attendances
            ->filter(fn($att) => $att->status->value === 'absent')
            ->count();

        // Promedio general (solo numéricas)
        $overallAverage = $calcAverage->overall($enrollment);

        // Promedio por lapso
        $lapseAverages = [];
        foreach ($lapses as $lapse) {
            $lapseScores = collect($gradesMatrix)
                ->map(fn($m) => $m['lapses'][$lapse->id]['definitive'] ?? null)
                ->filter()
                ->values();
            $lapseAverages[$lapse->id] = $lapseScores->isNotEmpty() ? round($lapseScores->avg(), 2) : null;
        }

        // Materias pendientes (arrastre) del estudiante
        $subjectDebts = \App\Models\SubjectDebt::with(['subject.gradeLevel', 'originSchoolYear'])
            ->where('student_id', $enrollment->student_id)
            ->get();

        return [
            'enrollment'          => $enrollment,
            'lapses'              => $lapses,
            'numericSubjects'     => $numericSubjects,
            'qualitativeSubjects' => $qualitativeSubjects,
            'gradesMatrix'        => $gradesMatrix,
            'qualitativeGrades'   => $qualitativeGrades,
            'absencesByLapse'     => $absencesByLapse,
            'totalAbsences'       => $totalAbsences,
            'overallAverage'      => $overallAverage,
            'lapseAverages'       => $lapseAverages,
            'subjectDebts'        => $subjectDebts,
        ];
    }
}
