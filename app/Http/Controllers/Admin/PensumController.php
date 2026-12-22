<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeLevel;
use App\Models\StudyPlan;
use App\Models\Subject;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PensumController extends Controller implements HasMiddleware
{
    use LogsActivity;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:subjects.view|subjects.manage|pensum.manage', only: ['index']),
            new Middleware('permission:pensum.manage', only: ['storePlan', 'updatePlan', 'destroyPlan']),
            new Middleware('permission:subjects.manage', only: ['storeSubject', 'updateSubject', 'destroySubject']),
        ];
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isCoordinator = $user && $user->isYearCoordinatorOnly();

        if ($isCoordinator) {
            $activePlan = StudyPlan::where('is_active', true)->orderBy('code')->first()
                ?? StudyPlan::orderByDesc('is_active')->orderBy('code')->first();
            $plans = $activePlan ? collect([$activePlan]) : collect();
        } else {
            $plans = StudyPlan::orderByDesc('is_active')->orderBy('code')->get();
            $selectedPlanId = $request->input('study_plan_id');
            $activePlan = $selectedPlanId
                ? StudyPlan::findOrFail($selectedPlanId)
                : ($plans->firstWhere('is_active', true) ?? $plans->first());
        }

        $gradeLevels = GradeLevel::orderBy('order_num')->get()->map(function (GradeLevel $level) use ($activePlan) {
            $subjects = Subject::query()
                ->withCount(['academicLoads', 'grades'])
                ->where('grade_level_id', $level->id)
                ->when($activePlan, fn ($q) => $q->where(function ($sub) use ($activePlan) {
                    $sub->where('study_plan_id', $activePlan->id)->orWhereNull('study_plan_id');
                }))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            $targetHours = (int) $level->order_num <= 2 ? 44 : 46;

            return [
                'id'           => $level->id,
                'name'         => $level->name,
                'order_num'    => $level->order_num,
                'target_hours' => $targetHours,
                'total_hours'  => (int) $subjects->sum('weekly_hours'),
                'subjects'     => $subjects,
            ];
        });

        return Inertia::render('Admin/Pensum/Index', [
            'plans'         => $plans,
            'activePlan'    => $activePlan,
            'isCoordinator' => $isCoordinator,
            'canDeletePlan' => $activePlan ? $this->isPlanDeletable($activePlan) : false,
            'gradeLevels'   => $gradeLevels,
        ]);
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'code'               => ['required', 'string', 'max:30', 'unique:study_plans,code'],
            'name'               => ['required', 'string', 'max:255'],
            'resolution'         => ['nullable', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:1000'],
            'is_active'          => ['required', 'boolean'],
            'clone_from_plan_id' => ['nullable', 'integer', 'exists:study_plans,id'],
        ]);

        $plan = DB::transaction(function () use ($data): StudyPlan {
            if ($data['is_active']) {
                StudyPlan::where('is_active', true)->update(['is_active' => false]);
            }

            $newPlan = StudyPlan::create([
                'code'        => trim($data['code']),
                'name'        => trim($data['name']),
                'resolution'  => !empty($data['resolution']) ? trim($data['resolution']) : null,
                'description' => !empty($data['description']) ? trim($data['description']) : null,
                'is_active'   => $data['is_active'],
            ]);

            if (!empty($data['clone_from_plan_id'])) {
                $sourceSubjects = Subject::where('study_plan_id', $data['clone_from_plan_id'])->get();
                foreach ($sourceSubjects as $source) {
                    Subject::create([
                        'name'              => $source->name,
                        'code'              => $source->code,
                        'grade_level_id'    => $source->grade_level_id,
                        'study_plan_id'     => $newPlan->id,
                        'weight'            => $source->weight,
                        'weekly_hours'      => $source->weekly_hours,
                        'sort_order'        => $source->sort_order,
                        'grading_type'      => $source->grading_type,
                        'affects_promotion' => $source->affects_promotion,
                        'is_mandatory'      => $source->is_mandatory,
                    ]);
                }
            }

            return $newPlan;
        });

        $this->auditLog('pensum', 'created', 'Creó Plan de Estudio: ' . $plan->code . ' — ' . $plan->name, $plan);

        return redirect()->route('admin.pensum.index', ['study_plan_id' => $plan->id])
            ->with('success', "Plan de Estudio {$plan->code} creado correctamente.");
    }

    public function updatePlan(Request $request, StudyPlan $studyPlan)
    {
        $data = $request->validate([
            'code'        => ['required', 'string', 'max:30', Rule::unique('study_plans', 'code')->ignore($studyPlan->id)],
            'name'        => ['required', 'string', 'max:255'],
            'resolution'  => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $studyPlan): void {
            if ($data['is_active']) {
                StudyPlan::where('id', '!=', $studyPlan->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $studyPlan->update([
                'code'        => trim($data['code']),
                'name'        => trim($data['name']),
                'resolution'  => !empty($data['resolution']) ? trim($data['resolution']) : null,
                'description' => !empty($data['description']) ? trim($data['description']) : null,
                'is_active'   => $data['is_active'],
            ]);
        });

        $this->auditLog('pensum', 'updated', 'Actualizó Plan de Estudio: ' . $studyPlan->code . ' — ' . $studyPlan->name, $studyPlan);

        return back()->with('success', "Plan de Estudio {$studyPlan->code} actualizado correctamente.");
    }

    public function destroyPlan(StudyPlan $studyPlan)
    {
        if ($studyPlan->is_active) {
            return back()->with('error', 'No se puede eliminar el Plan de Estudio activo. Active otro plan primero.');
        }

        if ($studyPlan->schoolYears()->exists()) {
            return back()->with('error', 'No se puede eliminar un Plan de Estudio asignado a uno o más períodos escolares.');
        }

        if ($this->planHasAcademicHistory($studyPlan)) {
            return back()->with('error', 'No se puede eliminar un Plan de Estudio cuyas áreas ya tienen cargas, calificaciones, asistencias o materias pendientes.');
        }

        $label = "{$studyPlan->code} — {$studyPlan->name}";

        DB::transaction(function () use ($studyPlan): void {
            Subject::where('study_plan_id', $studyPlan->id)->delete();
            $studyPlan->delete();
        });

        $this->auditLog('pensum', 'deleted', 'Eliminó Plan de Estudio sin uso: ' . $label);

        return redirect()->route('admin.pensum.index')
            ->with('success', "Plan de Estudio {$label} eliminado correctamente.");
    }

    public function storeSubject(Request $request)
    {
        $studyPlanId = (int) $request->input('study_plan_id');
        $gradeLevelId = (int) $request->input('grade_level_id');

        $data = $request->validate([
            'study_plan_id'     => ['required', 'integer', 'exists:study_plans,id'],
            'grade_level_id'    => ['required', 'integer', 'exists:grade_levels,id'],
            'name'              => [
                'required', 'string', 'max:255',
                Rule::unique('subjects', 'name')
                    ->where('study_plan_id', $studyPlanId)
                    ->where('grade_level_id', $gradeLevelId),
            ],
            'code'              => [
                'required', 'string', 'max:30',
                Rule::unique('subjects', 'code')->where('study_plan_id', $studyPlanId),
            ],
            'weekly_hours'      => ['required', 'integer', 'min:1', 'max:20'],
            'sort_order'        => ['required', 'integer', 'min:1', 'max:999'],
            'grading_type'      => ['required', 'in:numeric,qualitative'],
            'affects_promotion' => ['required', 'boolean'],
            'is_mandatory'      => ['required', 'boolean'],
        ], [
            'name.unique' => 'Ya existe un área con ese nombre en este año del plan.',
            'code.unique' => 'Ya existe un área con ese código en este plan de estudio.',
        ]);

        if ($data['is_mandatory']) {
            $this->validateMandatoryHours($studyPlanId, $gradeLevelId, (int) $data['weekly_hours']);
        }

        $subject = Subject::create([
            ...$data,
            'weight' => 1.00,
        ]);

        $this->auditLog('pensum', 'created', 'Creó área en el Pensum de Estudio: ' . $subject->name, $subject);

        return back()->with('success', 'Área agregada al pensum correctamente.');
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $studyPlanId = $subject->study_plan_id;
        $gradeLevelId = $subject->grade_level_id;

        $data = $request->validate([
            'name'              => [
                'required', 'string', 'max:255',
                Rule::unique('subjects', 'name')
                    ->where('study_plan_id', $studyPlanId)
                    ->where('grade_level_id', $gradeLevelId)
                    ->ignore($subject->id),
            ],
            'code'              => [
                'required', 'string', 'max:30',
                Rule::unique('subjects', 'code')
                    ->where('study_plan_id', $studyPlanId)
                    ->ignore($subject->id),
            ],
            'weekly_hours'      => ['required', 'integer', 'min:1', 'max:20'],
            'sort_order'        => ['required', 'integer', 'min:1', 'max:999'],
            'grading_type'      => ['required', 'in:numeric,qualitative'],
            'affects_promotion' => ['required', 'boolean'],
            'is_mandatory'      => ['required', 'boolean'],
        ], [
            'name.unique' => 'Ya existe un área con ese nombre en este año del plan.',
            'code.unique' => 'Ya existe un área con ese código en este plan de estudio.',
        ]);

        if ($data['is_mandatory'] && $studyPlanId) {
            $this->validateMandatoryHours($studyPlanId, $gradeLevelId, (int) $data['weekly_hours'], $subject->id);
        }

        $subject->update($data);

        $this->auditLog('pensum', 'updated', 'Actualizó reglas de pensum para: ' . $subject->name, $subject);

        return back()->with('success', 'Reglas del área actualizadas correctamente.');
    }

    public function destroySubject(Subject $subject)
    {
        if ($subject->academicLoads()->exists() || $subject->grades()->exists()) {
            return back()->with('error', 'No se puede eliminar un área que ya tiene cargas académicas o calificaciones registradas.');
        }

        $name = $subject->name;
        $subject->delete();

        $this->auditLog('pensum', 'deleted', 'Eliminó área del Pensum de Estudio: ' . $name);

        return back()->with('success', 'Área eliminada del pensum correctamente.');
    }

    private function validateMandatoryHours(int $studyPlanId, int $gradeLevelId, int $newHours, ?int $ignoreSubjectId = null): void
    {
        $level = GradeLevel::findOrFail($gradeLevelId);
        $targetHours = (int) $level->order_num <= 2 ? 44 : 46;

        $currentMandatoryHours = (int) Subject::where('study_plan_id', $studyPlanId)
            ->where('grade_level_id', $gradeLevelId)
            ->where('is_mandatory', true)
            ->when($ignoreSubjectId, fn ($q) => $q->where('id', '!=', $ignoreSubjectId))
            ->sum('weekly_hours');

        if (($currentMandatoryHours + $newHours) > $targetHours) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'weekly_hours' => "Las áreas obligatorias de {$level->name} superarían el tope normativo de {$targetHours}h semanales (actual: {$currentMandatoryHours}h).",
            ]);
        }
    }

    private function isPlanDeletable(StudyPlan $plan): bool
    {
        return !$plan->is_active
            && !$plan->schoolYears()->exists()
            && !$this->planHasAcademicHistory($plan);
    }

    private function planHasAcademicHistory(StudyPlan $plan): bool
    {
        $subjectIds = Subject::where('study_plan_id', $plan->id)->pluck('id');
        if ($subjectIds->isEmpty()) {
            return false;
        }

        return DB::table('academic_loads')->whereIn('subject_id', $subjectIds)->exists()
            || DB::table('grades')->whereIn('subject_id', $subjectIds)->exists()
            || DB::table('attendances')->whereIn('subject_id', $subjectIds)->exists()
            || DB::table('subject_debts')->whereIn('subject_id', $subjectIds)->exists();
    }
}
