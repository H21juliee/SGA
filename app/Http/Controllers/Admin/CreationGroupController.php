<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\CreationGroup;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\User;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CreationGroupController extends Controller implements HasMiddleware
{
    use LogsActivity;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic_load.view', only: ['index']),
            new Middleware('permission:academic_load.manage|academic_load.assign', only: ['store', 'update', 'destroy', 'syncEnrollments']),
        ];
    }

    public function index(Request $request)
    {
        $years = SchoolYear::orderByDesc('start_date')->get();
        $schoolYearId = (int) $request->input('school_year_id', SchoolYear::active()->value('id') ?? 0);
        $selectedYear = $schoolYearId ? SchoolYear::find($schoolYearId) : null;

        $gradeLevels = GradeLevel::orderBy('order_num')->get(['id', 'name', 'order_num']);
        $teachers = User::role('Docente')->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $groups = collect();
        $enrollmentsByGrade = [];

        if ($selectedYear) {
            $groups = CreationGroup::where('school_year_id', $selectedYear->id)
                ->with([
                    'gradeLevel:id,name,order_num',
                    'subject:id,name',
                    'teacher:id,name',
                    'enrollments' => fn ($q) => $q->with(['student:id,first_name,last_name,cedula', 'section:id,name,grade_level_id']),
                ])
                ->orderBy('name')
                ->get();

            $yearEnrollments = Enrollment::where('school_year_id', $selectedYear->id)
                ->whereNotIn('status', [EnrollmentStatus::WITHDRAWN])
                ->with(['student:id,first_name,last_name,cedula', 'section:id,name,grade_level_id'])
                ->get()
                ->sortBy(fn (Enrollment $e) => sprintf('%s-%s', $e->section?->name ?? '', $e->student?->last_name ?? ''));

            foreach ($yearEnrollments as $enrollment) {
                $gId = $enrollment->section?->grade_level_id;
                if (!$gId) {
                    continue;
                }
                $enrollmentsByGrade[$gId][] = [
                    'id'           => $enrollment->id,
                    'student_name' => trim(($enrollment->student?->last_name ?? '') . ', ' . ($enrollment->student?->first_name ?? '')),
                    'cedula'       => $enrollment->student?->cedula,
                    'section_id'   => $enrollment->section_id,
                    'section_name' => $enrollment->section?->name ?? '—',
                ];
            }
        }

        return Inertia::render('Admin/CreationGroups/Index', [
            'years'              => $years,
            'selectedYearId'     => $selectedYear?->id,
            'gradeLevels'        => $gradeLevels,
            'teachers'           => $teachers,
            'groups'             => $groups,
            'enrollmentsByGrade' => $enrollmentsByGrade,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'teacher_id'     => ['nullable', 'integer', 'exists:users,id'],
            'name'           => ['required', 'string', 'max:120'],
        ]);

        $schoolYear = SchoolYear::findOrFail($data['school_year_id']);
        $subject = $this->resolveCreationSubject($schoolYear, (int) $data['grade_level_id']);

        if (!$subject) {
            return back()->with('error', 'No se encontró el área "Grupos de Creación, Recreación y Producción" en el Pensum de ese año.');
        }

        $exists = CreationGroup::where('school_year_id', $schoolYear->id)
            ->where('grade_level_id', $data['grade_level_id'])
            ->where('name', trim($data['name']))
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => 'Ya existe un grupo con ese nombre en este año y período.']);
        }

        $group = CreationGroup::create([
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $data['grade_level_id'],
            'subject_id'     => $subject->id,
            'teacher_id'     => $data['teacher_id'] ?: null,
            'name'           => trim($data['name']),
        ]);

        $this->auditLog('grupos_creacion', 'created', "Creó Grupo de Creación: {$group->name}", $group);

        return back()->with('success', 'Grupo de Creación registrado correctamente.');
    }

    public function update(Request $request, CreationGroup $creationGroup)
    {
        $data = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'name'       => ['required', 'string', 'max:120'],
        ]);

        $exists = CreationGroup::where('school_year_id', $creationGroup->school_year_id)
            ->where('grade_level_id', $creationGroup->grade_level_id)
            ->where('name', trim($data['name']))
            ->where('id', '!=', $creationGroup->id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => 'Ya existe un grupo con ese nombre en este año y período.']);
        }

        $creationGroup->update([
            'name'       => trim($data['name']),
            'teacher_id' => $data['teacher_id'] ?: null,
        ]);

        $this->auditLog('grupos_creacion', 'updated', "Actualizó Grupo de Creación: {$creationGroup->name}", $creationGroup);

        return back()->with('success', 'Grupo de Creación actualizado.');
    }

    public function destroy(CreationGroup $creationGroup)
    {
        $name = $creationGroup->name;
        $creationGroup->delete();

        $this->auditLog('grupos_creacion', 'deleted', "Eliminó Grupo de Creación: {$name}");

        return back()->with('success', 'Grupo de Creación eliminado.');
    }

    public function syncEnrollments(Request $request, CreationGroup $creationGroup)
    {
        $data = $request->validate([
            'enrollment_ids'   => ['present', 'array'],
            'enrollment_ids.*' => ['integer', 'exists:enrollments,id'],
        ]);

        $validIds = Enrollment::whereIn('id', $data['enrollment_ids'])
            ->where('school_year_id', $creationGroup->school_year_id)
            ->whereHas('section', fn ($q) => $q->where('grade_level_id', $creationGroup->grade_level_id))
            ->pluck('id')
            ->toArray();

        DB::transaction(function () use ($creationGroup, $validIds): void {
            // Un estudiante solo debe pertenecer a un grupo de creación por año escolar
            if (!empty($validIds)) {
                $otherGroupIds = CreationGroup::where('school_year_id', $creationGroup->school_year_id)
                    ->where('id', '!=', $creationGroup->id)
                    ->pluck('id');

                if ($otherGroupIds->isNotEmpty()) {
                    DB::table('creation_group_enrollments')
                        ->whereIn('creation_group_id', $otherGroupIds)
                        ->whereIn('enrollment_id', $validIds)
                        ->delete();
                }
            }

            $creationGroup->enrollments()->sync($validIds);
        });

        $this->auditLog('grupos_creacion', 'updated', "Actualizó matrícula ({$creationGroup->name}): " . count($validIds) . " estudiante(s)", $creationGroup);

        return back()->with('success', 'Estudiantes del grupo actualizados correctamente.');
    }

    private function resolveCreationSubject(SchoolYear $schoolYear, int $gradeLevelId): ?Subject
    {
        return Subject::query()
            ->where('grade_level_id', $gradeLevelId)
            ->when($schoolYear->study_plan_id, fn ($q) => $q->where('study_plan_id', $schoolYear->study_plan_id))
            ->whereRaw('LOWER(name) LIKE ?', ['%grupos de creación%'])
            ->first()
            ?? Subject::query()
                ->where('grade_level_id', $gradeLevelId)
                ->where('grading_type', 'qualitative')
                ->whereRaw('LOWER(name) LIKE ?', ['%grupos de creación%'])
                ->first();
    }
}
