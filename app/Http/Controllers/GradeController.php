<?php

namespace App\Http\Controllers;

use App\Actions\Grades\StoreGradeAction;
use App\DTOs\GradeDTO;
use App\Http\Requests\StoreGradeRequest;
use App\Models\AcademicLoad;
use App\Models\CreationGroup;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Lapse;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Traits\ValidatesTeacherLoad;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GradeController extends Controller
{
    use ValidatesTeacherLoad;
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolYears = SchoolYear::orderBy('start_date', 'desc')->get();
        
        $selectedYearId = $request->input('school_year_id');
        
        if ($selectedYearId) {
            $selectedYear = SchoolYear::with('lapses')->findOrFail($selectedYearId);
        } else {
            $selectedYear = SchoolYear::active()->with('lapses')->first();
        }

        if (!$selectedYear) {
            return Inertia::render('Grades/Index', [
                'loads'       => [], 
                'activeYear'  => null,
                'schoolYears' => $schoolYears,
                'openLapseId' => null,
            ]);
        }

        // Si es docente, solo mostrar su carga académica en ese año
        if ($user->hasRole('Docente')) {
            $loads = AcademicLoad::where('teacher_id', $user->id)
                ->where('school_year_id', $selectedYear->id)
                ->with(['subject', 'section.gradeLevel'])
                ->get();
        } else {
            $loads = AcademicLoad::where('school_year_id', $selectedYear->id)
                ->with(['subject', 'section.gradeLevel', 'teacher'])
                ->get();
        }

        $enrollmentCounts = Enrollment::where('school_year_id', $selectedYear->id)
            ->whereNotIn('status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->selectRaw('section_id, count(*) as total')
            ->groupBy('section_id')
            ->pluck('total', 'section_id')
            ->toArray();

        $gradesCounts = Grade::join('enrollments', 'enrollments.id', '=', 'grades.enrollment_id')
            ->where('enrollments.school_year_id', $selectedYear->id)
            ->whereNotIn('enrollments.status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->whereNotNull('grades.score')
            ->selectRaw('grades.subject_id, enrollments.section_id, grades.lapse_id, count(*) as total')
            ->groupBy('grades.subject_id', 'enrollments.section_id', 'grades.lapse_id')
            ->get();

        $gradesMap = [];
        foreach ($gradesCounts as $g) {
            $gradesMap[$g->subject_id . '_' . $g->section_id . '_' . $g->lapse_id] = $g->total;
        }

        $openLapse = $selectedYear->lapses->firstWhere('is_open', true);

        $enrichedLoads = $loads
            ->reject(fn ($load) => str_contains(mb_strtolower($load->subject?->name ?? ''), 'grupos de creación'))
            ->map(function ($load) use ($enrollmentCounts, $gradesMap, $selectedYear) {
            $studentsCount = $enrollmentCounts[$load->section_id] ?? 0;
            $lapsesCount = $selectedYear->lapses->count();
            
            $lapsesProgress = [];
            $totalAnnualLoaded = 0;
            foreach ($selectedYear->lapses as $lapse) {
                $loaded = $gradesMap[$load->subject_id . '_' . $load->section_id . '_' . $lapse->id] ?? 0;
                $pct = $studentsCount > 0 ? round(($loaded / $studentsCount) * 100, 1) : 0;
                $lapsesProgress[$lapse->id] = [
                    'id'         => $lapse->id,
                    'name'       => $lapse->name,
                    'is_open'    => (bool) $lapse->is_open,
                    'loaded'     => $loaded,
                    'expected'   => $studentsCount,
                    'percentage' => $pct,
                ];
                $totalAnnualLoaded += $loaded;
            }
            
            $totalAnnualExpected = $studentsCount * max(1, $lapsesCount);
            $totalAnnualPct = $totalAnnualExpected > 0 ? round(($totalAnnualLoaded / $totalAnnualExpected) * 100, 1) : 0;

            $arr = $load->toArray();
            $arr['is_creation_group']       = false;
            $arr['students_count']          = $studentsCount;
            $arr['lapses_progress']         = $lapsesProgress;
            $arr['total_annual_loaded']     = $totalAnnualLoaded;
            $arr['total_annual_expected']   = $totalAnnualExpected;
            $arr['total_annual_percentage'] = $totalAnnualPct;
            return $arr;
        })->values();

        // Grupos de Creación asignados al docente (o todos para Admin/Coordinación)
        $creationGroupsQuery = CreationGroup::where('school_year_id', $selectedYear->id)
            ->with(['gradeLevel', 'subject', 'teacher', 'enrollments:id']);
        if ($user->hasRole('Docente')) {
            $creationGroupsQuery->where('teacher_id', $user->id);
        }
        $creationGroups = $creationGroupsQuery->orderBy('name')->get();

        $groupCards = $creationGroups->map(function (CreationGroup $group) use ($selectedYear) {
            $enrollmentIds = $group->enrollments->pluck('id');
            $studentsCount = $enrollmentIds->count();
            $lapsesCount = max(1, $selectedYear->lapses->count());

            $loadedByLapse = $studentsCount > 0
                ? Grade::where('subject_id', $group->subject_id)
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->whereNotNull('score')
                    ->selectRaw('lapse_id, count(*) as total')
                    ->groupBy('lapse_id')
                    ->pluck('total', 'lapse_id')
                : collect();

            $lapsesProgress = [];
            $totalAnnualLoaded = 0;
            foreach ($selectedYear->lapses as $lapse) {
                $loaded = (int) ($loadedByLapse[$lapse->id] ?? 0);
                $pct = $studentsCount > 0 ? round(($loaded / $studentsCount) * 100, 1) : 0;
                $lapsesProgress[$lapse->id] = [
                    'id'         => $lapse->id,
                    'name'       => $lapse->name,
                    'is_open'    => (bool) $lapse->is_open,
                    'loaded'     => $loaded,
                    'expected'   => $studentsCount,
                    'percentage' => $pct,
                ];
                $totalAnnualLoaded += $loaded;
            }

            $totalAnnualExpected = $studentsCount * $lapsesCount;
            $totalAnnualPct = $totalAnnualExpected > 0 ? round(($totalAnnualLoaded / $totalAnnualExpected) * 100, 1) : 0;

            return [
                'id'                      => 'cg_' . $group->id,
                'is_creation_group'       => true,
                'creation_group_id'       => $group->id,
                'subject_id'              => $group->subject_id,
                'section_id'              => null,
                'subject'                 => $group->subject,
                'teacher'                 => $group->teacher,
                'section'                 => [
                    'id'          => null,
                    'name'        => $group->name,
                    'grade_level' => $group->gradeLevel,
                ],
                'students_count'          => $studentsCount,
                'lapses_progress'         => $lapsesProgress,
                'total_annual_loaded'     => $totalAnnualLoaded,
                'total_annual_expected'   => $totalAnnualExpected,
                'total_annual_percentage' => $totalAnnualPct,
            ];
        });

        // Contar materias por sección sin docente asignado en este período escolar
        $yearSections = Section::where('school_year_id', $selectedYear->id)->get(['id', 'grade_level_id']);
        $planSubjectsByGrade = \App\Models\Subject::query()
            ->when($selectedYear->study_plan_id, fn ($q) => $q->where('study_plan_id', $selectedYear->study_plan_id))
            ->get(['id', 'grade_level_id', 'name'])
            ->reject(fn ($s) => str_contains(mb_strtolower($s->name), 'grupos de creación'))
            ->groupBy('grade_level_id');

        $assignedPairs = AcademicLoad::where('school_year_id', $selectedYear->id)
            ->whereNotNull('teacher_id')
            ->get(['section_id', 'subject_id'])
            ->map(fn ($l) => "{$l->section_id}|{$l->subject_id}")
            ->flip();

        $unassignedSubjectsCount = 0;
        foreach ($yearSections as $sec) {
            foreach ($planSubjectsByGrade->get($sec->grade_level_id, collect()) as $sub) {
                if (!$assignedPairs->has("{$sec->id}|{$sub->id}")) {
                    $unassignedSubjectsCount++;
                }
            }
        }
        $unassignedSubjectsCount += CreationGroup::where('school_year_id', $selectedYear->id)
            ->whereNull('teacher_id')
            ->count();

        return Inertia::render('Grades/Index', [
            'loads'                   => $enrichedLoads->concat($groupCards)->values(),
            'activeYear'              => $selectedYear,
            'lapses'                  => $selectedYear->lapses,
            'schoolYears'             => $schoolYears,
            'openLapseId'             => $openLapse?->id,
            'unassignedSubjectsCount' => $unassignedSubjectsCount,
        ]);
    }

    public function creationGroupDatagrid(Request $request, CreationGroup $creationGroup, Lapse $lapse)
    {
        $user = $request->user();
        if ($user->hasRole('Docente') && (int) $creationGroup->teacher_id !== (int) $user->id) {
            abort(403, 'No tienes asignado este Grupo de Creación.');
        }

        $creationGroup->load(['gradeLevel', 'subject']);

        $enrollments = $creationGroup->enrollments()
            ->whereNotIn('status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->with([
                'student',
                'section',
                'grades' => fn ($q) => $q->where('subject_id', $creationGroup->subject_id)
                    ->where('lapse_id', $lapse->id),
            ])
            ->get()
            ->sortBy('student.last_name');

        return Inertia::render('Grades/DataGrid', [
            'section'         => [
                'id'          => null,
                'name'        => $creationGroup->name,
                'grade_level' => $creationGroup->gradeLevel,
            ],
            'subject'         => $creationGroup->subject,
            'lapse'           => $lapse,
            'enrollments'     => $enrollments->values(),
            'isCreationGroup' => true,
        ]);
    }

    public function datagrid(Request $request, Section $section, Subject $subject, Lapse $lapse)
    {
        $this->authorizeLoad($section->id, $subject->id);

        $enrollments = Enrollment::where('section_id', $section->id)
            ->where('school_year_id', $section->school_year_id)
            ->whereNotIn('status', [\App\Enums\EnrollmentStatus::WITHDRAWN])
            ->with([
                'student',
                'grades' => fn($q) => $q->where('subject_id', $subject->id)
                                         ->where('lapse_id', $lapse->id),
            ])
            ->get()
            ->sortBy('student.last_name');

        return Inertia::render('Grades/DataGrid', [
            'section' => $section->load('gradeLevel'),
            'subject' => $subject,
            'lapse' => $lapse,
            'enrollments' => $enrollments->values(),
        ]);
    }

    public function update(StoreGradeRequest $request, StoreGradeAction $action)
    {
        $enrollment = Enrollment::findOrFail($request->input('enrollment_id'));
        $this->authorizeEnrollmentLoad($enrollment->id, $request->input('subject_id'), $enrollment->section_id);

        $lapse = Lapse::with('schoolYear')->findOrFail($request->input('lapse_id'));
        $schoolYear = $lapse->schoolYear;
        
        if (!$lapse->is_open || ($schoolYear && ($schoolYear->is_closed || !$schoolYear->is_active))) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'No se pueden modificar notas en un lapso o año escolar cerrado.'], 422);
            }
            return back()->withErrors(['message' => 'No se pueden modificar notas en un lapso o año escolar cerrado.']);
        }

        $dto = GradeDTO::fromRequest($request);
        $action->execute($dto);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Nota guardada correctamente.',
                'score' => $dto->score,
            ]);
        }

        return back()->with('success', 'Nota guardada correctamente.');
    }

    public function batchUpdate(Request $request, StoreGradeAction $action)
    {
        $request->validate([
            'changes' => ['required', 'array'],
            'changes.*.enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'changes.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'changes.*.lapse_id' => ['required', 'integer', 'exists:lapses,id'],
            'changes.*.score' => ['required', 'numeric', 'min:1', 'max:20'],
        ]);

        // Validar que el docente tenga acceso a la carga (usamos el primer registro)
        $first = $request->input('changes')[0];
        $enrollment = Enrollment::findOrFail($first['enrollment_id']);
        $this->authorizeEnrollmentLoad($enrollment->id, $first['subject_id'], $enrollment->section_id);

        // Validar que el lapso del primer cambio esté abierto y que el año no esté cerrado
        $lapse = Lapse::with('schoolYear')->findOrFail($first['lapse_id']);
        $schoolYear = $lapse->schoolYear;

        if (!$lapse->is_open || ($schoolYear && ($schoolYear->is_closed || !$schoolYear->is_active))) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'No se pueden modificar notas en un lapso o año escolar cerrado.'], 422);
            }
            return back()->withErrors(['message' => 'No se pueden modificar notas en un lapso o año escolar cerrado.']);
        }

        foreach ($request->input('changes') as $change) {
            $dto = GradeDTO::fromArray($change);
            $action->execute($dto);
        }

        return back()->with('success', 'Notas guardadas correctamente.');
    }
}
