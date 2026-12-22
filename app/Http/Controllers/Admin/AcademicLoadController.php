<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicLoad;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Models\GradeLevel;
use App\Traits\AuthorizesCoordinatedLevels;
use App\Traits\LogsActivity;
use App\Traits\ValidatesActiveSchoolYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AcademicLoadController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    use LogsActivity, AuthorizesCoordinatedLevels, ValidatesActiveSchoolYear;
    public static function middleware(): array
    {
        return [
        new \Illuminate\Routing\Controllers\Middleware('permission:academic_load.view', only: ['index']),
        new \Illuminate\Routing\Controllers\Middleware('permission:academic_load.manage', only: ['store', 'update', 'destroy']),
        new \Illuminate\Routing\Controllers\Middleware('permission:academic_load.assign', only: ['assign', 'assignBatch']),
        ];
    }
    public function index(Request $request)
    {
        $user = $request->user();
        $isCoordinator = $user && $user->isYearCoordinatorOnly();
        $activeYear = SchoolYear::active()->first();

        if ($isCoordinator) {
            $schoolYearId = $activeYear?->id;
            $years = $activeYear ? collect([$activeYear]) : collect();
        } else {
            $schoolYearId = $request->input('school_year_id', $activeYear?->id);
            $years = SchoolYear::orderByDesc('start_date')->get();
        }
        $teachers = User::role('Docente')
            ->with('teacherGradeLevels:id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'grade_level_ids' => $t->teacherGradeLevels->pluck('id')->map(fn ($id) => (int) $id)->values()->toArray(),
                ];
            });
        
        $tree = [];

        if ($schoolYearId) {
            $selectedYear = SchoolYear::find($schoolYearId);
            $studyPlanId = $selectedYear?->study_plan_id;
            $coordinatedLevelIds = $isCoordinator
                ? $user->coordinatedGradeLevelIds((int) $schoolYearId)
                : [];
            $gradeLevels = GradeLevel::query()
                ->when($isCoordinator, fn ($q) => $q->whereIn('id', $coordinatedLevelIds))
                ->orderBy('order_num')
                ->get();
            $sections = Section::where('school_year_id', $schoolYearId)->get()->groupBy('grade_level_id');
            $subjects = Subject::query()
                ->when($studyPlanId, fn ($q) => $q->where('study_plan_id', $studyPlanId))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy('grade_level_id');
            $loads = AcademicLoad::where('school_year_id', $schoolYearId)
                ->with('teacher:id,name')
                ->get();

            foreach ($gradeLevels as $grade) {
                $gradeSections = $sections->get($grade->id, collect());
                
                if ($gradeSections->isEmpty()) {
                    continue; // Skip grade levels without sections in this year
                }
                
                $gradeSubjects = $subjects->get($grade->id, collect());
                
                $gradeData = [
                    'id' => $grade->id,
                    'name' => $grade->name,
                    'sections' => []
                ];
                
                foreach ($gradeSections as $section) {
                    $sectionData = [
                        'id' => $section->id,
                        'name' => $section->name, // Solo "A", "B", etc.
                        'subjects' => []
                    ];
                    
                    foreach ($gradeSubjects as $subject) {
                        $load = $loads->where('section_id', $section->id)
                                      ->where('subject_id', $subject->id)
                                      ->first();
                                      
                        $sectionData['subjects'][] = [
                            'id'                => $subject->id,
                            'name'              => $subject->name,
                            'weekly_hours'      => $subject->weekly_hours ?? 4,
                            'is_creation_group' => str_contains(mb_strtolower($subject->name), 'grupos de creación'),
                            'teacher_id'        => $load ? $load->teacher_id : null,
                            'teacher_name'      => $load?->teacher?->name,
                            'load_id'           => $load ? $load->id : null
                        ];
                    }
                    
                    $gradeData['sections'][] = $sectionData;
                }
                
                // Sort sections alphabetically (A, B, C...)
                usort($gradeData['sections'], function($a, $b) {
                    return strcmp($a['name'], $b['name']);
                });
                
                $tree[] = $gradeData;
            }
        }

        return Inertia::render('Admin/AcademicLoads/Index', [
            'tree'          => $tree,
            'years'         => $years,
            'teachers'      => $teachers,
            'isCoordinator' => $isCoordinator,
            'filters'       => [
                'school_year_id' => $schoolYearId,
            ],
        ]);
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'school_year_id' => 'required|exists:school_years,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id',
        ]);

        $schoolYear = SchoolYear::findOrFail($validated['school_year_id']);
        if ($errorResponse = $this->ensureSchoolYearEditable($schoolYear, $request)) {
            return $errorResponse;
        }

        if (empty($validated['teacher_id'])) {
            AcademicLoad::where('school_year_id', $validated['school_year_id'])
                ->where('section_id', $validated['section_id'])
                ->where('subject_id', $validated['subject_id'])
                ->delete();
            return back()->with('success', 'Docente removido de la materia.');
        }

        $teacher = User::with('teacherGradeLevels:id')->findOrFail($validated['teacher_id']);
        $section = Section::with('gradeLevel:id,name')->findOrFail($validated['section_id']);
        $this->authorizeCoordinatedSection($request->user(), $section);
        $allowedGradeIds = $teacher->teacherGradeLevels->pluck('id')->map(fn ($id) => (int) $id)->toArray();

        if (empty($allowedGradeIds)) {
            return back()->with('error', "{$teacher->name} no tiene años académicos asignados en su perfil. Dirección debe asignarlos primero en Usuarios.");
        }

        if (!in_array((int) $section->grade_level_id, $allowedGradeIds, true)) {
            return back()->with('error', "{$teacher->name} no está habilitado(a) para impartir clases en {$section->gradeLevel?->name}.");
        }

        AcademicLoad::updateOrCreate(
            [
                'school_year_id' => $validated['school_year_id'],
                'section_id'     => $validated['section_id'],
                'subject_id'     => $validated['subject_id'],
            ],
            ['teacher_id' => $validated['teacher_id']]
        );

        $subject = Subject::find($validated['subject_id']);
        $this->auditLog('carga_academica', 'updated',
            "Asignó a {$teacher->name} en {$subject->name} / {$section->name}"
        );

        return back()->with('success', 'Docente asignado a la materia.');
    }

    public function assignBatch(Request $request)
    {
        $validated = $request->validate([
            'school_year_id'      => ['required', 'integer', 'exists:school_years,id'],
            'teacher_id'          => ['nullable', 'integer', 'exists:users,id'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.section_id'  => ['required', 'integer', 'exists:sections,id'],
            'items.*.subject_id'  => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $schoolYearId = (int) $validated['school_year_id'];
        $schoolYear = SchoolYear::findOrFail($schoolYearId);
        if ($errorResponse = $this->ensureSchoolYearEditable($schoolYear, $request)) {
            return $errorResponse;
        }
        $teacherId = $validated['teacher_id'] ? (int) $validated['teacher_id'] : null;

        $sectionIds = array_values(array_unique(array_column($validated['items'], 'section_id')));
        $sections = Section::with('gradeLevel:id,name')->whereIn('id', $sectionIds)->get()->keyBy('id');

        foreach ($sections as $sec) {
            $this->authorizeCoordinatedSection($request->user(), $sec);
        }

        if ($teacherId) {
            $teacher = User::with('teacherGradeLevels:id')->findOrFail($teacherId);
            $allowedGradeIds = $teacher->teacherGradeLevels->pluck('id')->map(fn ($id) => (int) $id)->toArray();

            if (empty($allowedGradeIds)) {
                return back()->with('error', "{$teacher->name} no tiene años académicos asignados en su perfil. Dirección debe asignarlos primero en Usuarios.");
            }

            foreach ($validated['items'] as $item) {
                $sec = $sections->get($item['section_id']);
                if (!$sec || !in_array((int) $sec->grade_level_id, $allowedGradeIds, true)) {
                    $gradeName = $sec?->gradeLevel?->name ?? 'ese año';
                    return back()->with('error', "{$teacher->name} no está habilitado(a) para impartir clases en {$gradeName}.");
                }
            }
        }

        DB::transaction(function () use ($validated, $schoolYearId, $teacherId): void {
            foreach ($validated['items'] as $item) {
                if (!$teacherId) {
                    AcademicLoad::where('school_year_id', $schoolYearId)
                        ->where('section_id', $item['section_id'])
                        ->where('subject_id', $item['subject_id'])
                        ->delete();
                } else {
                    AcademicLoad::updateOrCreate(
                        [
                            'school_year_id' => $schoolYearId,
                            'section_id'     => $item['section_id'],
                            'subject_id'     => $item['subject_id'],
                        ],
                        ['teacher_id' => $teacherId]
                    );
                }
            }
        });

        $count = count($validated['items']);
        if (!$teacherId) {
            $this->auditLog('carga_academica', 'updated', "Removió docente en lote ({$count} asignaciones)");
            return back()->with('success', "Se removió el docente de {$count} sección(es).");
        }

        $teacher = User::find($teacherId);
        $this->auditLog('carga_academica', 'updated', "Asignó en lote a {$teacher->name} en {$count} sección(es)");

        return back()->with('success', "{$teacher->name} asignado(a) en {$count} sección(es).");
    }

    public function store(Request $request) { return back(); }
    public function destroy(AcademicLoad $academicLoad) { return back(); }
}