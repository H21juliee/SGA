<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeLevel;
use App\Models\StudyPlan;
use App\Models\Subject;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SubjectController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    use LogsActivity;
    public static function middleware(): array
    {
        return [
        new \Illuminate\Routing\Controllers\Middleware('permission:subjects.view', only: ['index', 'show']),
        new \Illuminate\Routing\Controllers\Middleware('permission:subjects.manage', only: ['store', 'update', 'destroy']),
        ];
    }
    public function index(Request $request)
    {
        $search = $request->input('search');
        $sort = $request->input('sort', 'grade_level_id');
        $direction = $request->input('direction', 'asc');
        
        $allowedSorts = ['code', 'name', 'grade_level_id', 'is_active'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'grade_level_id';
        }

        $subjects = Subject::with('gradeLevel')
            ->withCount(['academicLoads', 'grades'])
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhereHas('gradeLevel', function($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%");
                      });
            })
            ->orderBy($sort, $direction)
            ->get();

        return Inertia::render('Admin/Subjects/Index', [
            'subjects' => $subjects,
            'levels' => GradeLevel::orderBy('order_num')->get(),
            'filters' => [
                'search' => $search,
                'sort' => $sort,
                'direction' => $direction,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $studyPlanId = $request->input('study_plan_id') ?: StudyPlan::where('is_active', true)->value('id');
        $gradeLevelId = (int) $request->input('grade_level_id');

        $validated = $request->validate([
            'grade_level_id' => 'required|exists:grade_levels,id',
            'name'           => [
                'required', 'string', 'max:100',
                Rule::unique('subjects', 'name')
                    ->where('study_plan_id', $studyPlanId)
                    ->where('grade_level_id', $gradeLevelId),
            ],
            'code'           => [
                'required', 'string', 'max:20',
                Rule::unique('subjects', 'code')->where('study_plan_id', $studyPlanId),
            ],
            // 'weight'         => 'integer|min:1|max:10',
            'grading_type'   => 'in:numeric,qualitative',
        ]);

        // Defaults
        $validated['study_plan_id'] = $studyPlanId;
        $validated['weight']        = $validated['weight'] ?? 10;
        $validated['grading_type']  = $validated['grading_type'] ?? 'numeric';
        $validated['affects_promotion'] = $validated['grading_type'] !== 'qualitative';

        $subject = Subject::create($validated);

        $this->auditLog('materias', 'created', "Creó la materia {$subject->name}", $subject);

        return back()->with('success', 'Materia creada exitosamente.');
    }

    public function update(Request $request, Subject $subject)
    {
        $studyPlanId = $subject->study_plan_id;
        $gradeLevelId = (int) $request->input('grade_level_id');

        $validated = $request->validate([
            'grade_level_id' => 'required|exists:grade_levels,id',
            'name'         => [
                'required', 'string', 'max:100',
                Rule::unique('subjects', 'name')
                    ->where('study_plan_id', $studyPlanId)
                    ->where('grade_level_id', $gradeLevelId)
                    ->ignore($subject->id),
            ],
            'code'         => [
                'required', 'string', 'max:20',
                Rule::unique('subjects', 'code')
                    ->where('study_plan_id', $studyPlanId)
                    ->ignore($subject->id),
            ],
            // 'weight'       => 'integer|min:1|max:10',
            'grading_type' => 'in:numeric,qualitative',
        ]);

        $validated['weight']       = $validated['weight'] ?? $subject->weight ?? 10;
        $validated['grading_type'] = $validated['grading_type'] ?? $subject->grading_type ?? 'numeric';

        $before = $subject->only(['name', 'code', 'grade_level_id']);
        $subject->update($validated);
        $diff = $this->diffProperties($before, array_intersect_key($validated, array_flip(['name', 'code', 'grade_level_id'])));

        $this->auditLog('materias', 'updated', "Editó la materia {$subject->name}", $subject, $diff);

        return back()->with('success', 'Materia actualizada.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->academicLoads()->exists() || $subject->grades()->exists()) {
            return back()->with('error', 'No se puede eliminar la materia porque ya está en uso en cargas o notas.');
        }

        $name = $subject->name;
        $subject->delete();

        $this->auditLog('materias', 'deleted', "Eliminó la materia {$name}");

        return back()->with('success', 'Materia eliminada.');
    }
}
