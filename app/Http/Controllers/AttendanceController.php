<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\RecordAttendanceAction;
use App\DTOs\AttendanceDTO;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\AcademicLoad;
use App\Models\AttendanceLock;
use App\Models\Enrollment;
use App\Models\Lapse;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Services\Attendance\AttendanceCoordinationService;
use App\Traits\AuthorizesCoordinatedLevels;
use App\Traits\ValidatesActiveSchoolYear;
use App\Traits\ValidatesTeacherLoad;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    use ValidatesTeacherLoad, AuthorizesCoordinatedLevels, ValidatesActiveSchoolYear;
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
            return Inertia::render('Attendance/Index', [
                'sections'    => [],
                'activeYear'  => null,
                'schoolYears' => $schoolYears,
            ]);
        }

        if ($user->hasRole('Docente')) {
            $loads = AcademicLoad::where('teacher_id', $user->id)
                ->where('school_year_id', $selectedYear->id)
                ->with(['section.gradeLevel', 'subject'])
                ->get();

            $sections = $loads->map(fn($l) => [
                'id'          => $l->section_id,
                'name'        => $l->section->name,
                'grade_level' => $l->section->gradeLevel,
                'subject'     => $l->subject,
            ]);
        } else {
            $sections = AcademicLoad::where('school_year_id', $selectedYear->id)
                ->with(['section.gradeLevel', 'subject'])
                ->get()
                ->map(fn($l) => [
                    'id'          => $l->section_id,
                    'name'        => $l->section->name,
                    'grade_level' => $l->section->gradeLevel,
                    'subject'     => $l->subject,
                ]);
        }

        return Inertia::render('Attendance/Index', [
            'sections'    => $sections,
            'activeYear'  => $selectedYear,
            'schoolYears' => $schoolYears,
        ]);
    }

    public function coordination(Request $request, AttendanceCoordinationService $coordinationService)
    {
        $user = $request->user();
        $isCoordinator = $user && $user->isYearCoordinatorOnly();

        $selectedYear = $isCoordinator
            ? SchoolYear::active()->with('lapses')->first()
            : ($request->input('school_year_id')
                ? SchoolYear::with('lapses')->findOrFail($request->input('school_year_id'))
                : SchoolYear::active()->with('lapses')->first());

        $schoolYears = $isCoordinator
            ? ($selectedYear ? collect([$selectedYear]) : collect())
            : SchoolYear::orderBy('start_date', 'desc')->get();

        if (!$selectedYear) {
            return Inertia::render('Attendance/Coordination', [
                'activeYear'       => null,
                'schoolYears'      => $schoolYears,
                'coordinationData' => null,
            ]);
        }

        $mode = $request->input('mode') === 'lapse' ? 'lapse' : 'daily';

        $coordinationData = $mode === 'lapse'
            ? $coordinationService->buildLapseSummary($user, $selectedYear, [
                'lapse_id'       => $request->input('lapse_id'),
                'grade_level_id' => $request->input('grade_level_id'),
                'section_id'     => $request->input('section_id'),
            ])
            : array_merge(['mode' => 'daily'], $coordinationService->build($user, $selectedYear, [
                'date'           => $request->input('date'),
                'grade_level_id' => $request->input('grade_level_id'),
                'section_id'     => $request->input('section_id'),
            ]));

        return Inertia::render('Attendance/Coordination', [
            'activeYear'       => $selectedYear,
            'schoolYears'      => $schoolYears,
            'coordinationData' => $coordinationData,
        ]);
    }

    public function coordinationSubjectDetail(Request $request, AttendanceCoordinationService $coordinationService)
    {
        $user = $request->user();
        if (!$user->can('attendance.coordinate')) {
            abort(403, 'Acceso restringido a Coordinación y Administración.');
        }

        $validated = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'lapse_id'   => ['required', 'integer', 'exists:lapses,id'],
        ]);

        $section = Section::findOrFail($validated['section_id']);
        if ($user->isYearCoordinatorOnly()) {
            $allowed = in_array((int) $section->grade_level_id, $user->coordinatedGradeLevelIds($section->school_year_id), true);
            if (!$allowed) {
                abort(403, 'No tiene permisos de coordinación para esta sección.');
            }
        }

        $subject = Subject::findOrFail($validated['subject_id']);
        $lapse = Lapse::findOrFail($validated['lapse_id']);

        return response()->json(
            $coordinationService->getSubjectLapseDetail($section, $subject, $lapse)
        );
    }

    public function datagrid(Request $request, Section $section)
    {
        $subjectId = $request->input('subject_id');
        $this->authorizeLoad($section->id, $subjectId);

        $subject = \App\Models\Subject::findOrFail($subjectId);
        
        $date = $request->input('date', now()->toDateString());
        $activeYear = SchoolYear::active()->with('lapses')->first();
        $activeLapse = $activeYear ? $activeYear->lapses()->where('is_open', true)->first() : null;

        $manualLock = AttendanceLock::where('subject_id', $subjectId)
            ->where('section_id', $section->id)
            ->whereDate('date', $date)
            ->first();

        $section->load(['gradeLevel', 'schoolYear']);
        $isHistoricalYear = !$section->schoolYear || !$section->schoolYear->is_active || $section->schoolYear->is_closed;

        // Bloqueado si hay cierre manual, si no hay lapso abierto o si el período escolar es histórico/cerrado
        $isLocked = (bool) $manualLock || !$activeLapse || $isHistoricalYear;

        $enrollments = Enrollment::where('section_id', $section->id)
            ->where('school_year_id', $section->school_year_id)
            ->active()
            ->with([
                'student',
                'attendances' => fn($q) => $q->where('date', $date)->where('subject_id', $subjectId),
            ])
            ->get()
            ->sortBy('student.last_name');

        return Inertia::render('Attendance/DataGrid', [
            'section'        => $section,
            'subject'        => $subject,
            'date'           => $date,
            'lapse'          => $activeLapse,
            'enrollments'    => $enrollments->values(),
            'isLocked'       => $isLocked,
            'isManualLocked' => (bool) $manualLock,
            'lockNotes'      => $manualLock?->notes,
        ]);
    }

    public function history(Request $request, Section $section, Subject $subject, Lapse $lapse)
    {
        $this->authorizeLoad($section->id, $subject->id);
        $this->authorizeCoordinatedSection($request->user(), $section);

        // Obtener todas las fechas únicas de asistencia para esta sesión
        $dates = \App\Models\Attendance::where('subject_id', $subject->id)
            ->whereHas('enrollment', fn($q) => $q->where('section_id', $section->id))
            ->where('lapse_id', $lapse->id)
            ->orderBy('date')
            ->pluck('date')
            ->unique()
            ->values();

        // Obtener alumnos y sus asistencias
        $enrollments = Enrollment::where('section_id', $section->id)
            ->active()
            ->with(['student', 'attendances' => fn($q) => 
                $q->where('subject_id', $subject->id)
                  ->where('lapse_id', $lapse->id)
            ])
            ->get()
            ->sortBy('student.last_name');

        // Obtener todos los lapsos del año para el selector
        $allLapses = SchoolYear::active()->first()->lapses;

        $section->load(['gradeLevel', 'schoolYear']);

        return Inertia::render('Attendance/History', [
            'section' => $section,
            'subject' => $subject,
            'lapse' => $lapse,
            'allLapses' => $allLapses,
            'dates' => $dates,
            'enrollments' => $enrollments->values(),
            'isSchoolYearEditable' => (bool) ($section->schoolYear && $section->schoolYear->is_active && !$section->schoolYear->is_closed),
        ]);
    }

    public function lock(Request $request, RecordAttendanceAction $action)
    {
        $data = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'date' => ['required', 'date'],
            'session_note' => ['nullable', 'string', 'max:500'],
            'changes' => ['nullable', 'array'],
            'changes.*.enrollment_id' => ['required_with:changes', 'integer', 'exists:enrollments,id'],
            'changes.*.subject_id' => ['required_with:changes', 'integer', 'exists:subjects,id'],
            'changes.*.date' => ['required_with:changes', 'date'],
            'changes.*.status' => ['required_with:changes', 'string'],
            'changes.*.lapse_id' => ['required_with:changes', 'integer', 'exists:lapses,id'],
            'changes.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->authorizeLoad($data['section_id'], $data['subject_id']);

        $section = Section::with('schoolYear')->findOrFail($data['section_id']);
        if ($errorResponse = $this->ensureSchoolYearEditable($section->schoolYear, $request)) {
            return $errorResponse;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request, $action): void {
            if (!empty($data['changes'])) {
                foreach ($data['changes'] as $change) {
                    $action->execute(AttendanceDTO::fromArray($change));
                }
            }

            AttendanceLock::updateOrCreate(
                [
                    'subject_id' => $data['subject_id'],
                    'section_id' => $data['section_id'],
                    'date' => $data['date'],
                ],
                [
                    'user_id' => $request->user()->id,
                    'notes' => !empty(trim((string) ($data['session_note'] ?? '')))
                        ? trim((string) $data['session_note'])
                        : null,
                ]
            );
        });

        return back()->with('success', 'Asistencia finalizada y bloqueada correctamente.');
    }

    public function unlock(Request $request)
    {
        if (!$request->user()->can('attendance.unlock')) {
            abort(403, 'No tiene permisos para reabrir pases de asistencia.');
        }

        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'date'       => ['required', 'date'],
        ]);

        $section = Section::with('schoolYear')->findOrFail($data['section_id']);
        if ($errorResponse = $this->ensureSchoolYearEditable($section->schoolYear, $request)) {
            return $errorResponse;
        }
        if ($request->user()->isYearCoordinatorOnly()) {
            $allowed = in_array((int) $section->grade_level_id, $request->user()->coordinatedGradeLevelIds($section->school_year_id), true);
            if (!$allowed) {
                abort(403, 'No tiene permisos de coordinación para esta sección.');
            }
        }

        AttendanceLock::where('subject_id', $data['subject_id'])
            ->where('section_id', $data['section_id'])
            ->whereDate('date', $data['date'])
            ->delete();

        return back()->with('success', 'Pase de asistencia reabierto correctamente.');
    }

    public function update(StoreAttendanceRequest $request, RecordAttendanceAction $action)
    {
        $subjectId = $request->input('subject_id');
        $date = $request->input('date');
        $enrollment = Enrollment::with('section.schoolYear')->findOrFail($request->input('enrollment_id'));

        $this->authorizeLoad($enrollment->section_id, $subjectId);
        if ($errorResponse = $this->ensureSchoolYearEditable($enrollment->section?->schoolYear, $request)) {
            return $errorResponse;
        }

        $isLocked = AttendanceLock::where('subject_id', $subjectId)
            ->where('section_id', $enrollment->section_id)
            ->where('date', $date)
            ->exists();

        if ($isLocked) {
            return back()->withErrors(['message' => 'Esta asistencia está bloqueada y no se puede modificar.']);
        }

        $dto = AttendanceDTO::fromArray($request->validated());
        $action->execute($dto);

        return back()->with('success', 'Asistencia registrada.');
    }

    public function batchUpdate(Request $request, RecordAttendanceAction $action)
    {
        $request->validate([
            'changes' => ['required', 'array'],
            'changes.*.enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'changes.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'changes.*.date' => ['required', 'date'],
            'changes.*.status' => ['required', 'string'],
            'changes.*.lapse_id' => ['required', 'integer', 'exists:lapses,id'],
            'changes.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Verificar bloqueo (tomamos el primero para validar la sesion)
        $first = $request->input('changes')[0];
        $enrollment = Enrollment::with('section.schoolYear')->findOrFail($first['enrollment_id']);
        
        $this->authorizeLoad($enrollment->section_id, $first['subject_id']);
        if ($errorResponse = $this->ensureSchoolYearEditable($enrollment->section?->schoolYear, $request)) {
            return $errorResponse;
        }

        $isLocked = AttendanceLock::where('subject_id', $first['subject_id'])
            ->where('section_id', $enrollment->section_id)
            ->where('date', $first['date'])
            ->exists();

        if ($isLocked) {
            return back()->withErrors(['message' => 'Esta asistencia está bloqueada y no se puede modificar.']);
        }

        foreach ($request->input('changes') as $change) {
            $dto = AttendanceDTO::fromArray($change);
            $action->execute($dto);
        }

        return back()->with('success', 'Asistencias guardadas correctamente.');
    }

    public function adjustFromHistory(Request $request, RecordAttendanceAction $action)
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'subject_id'    => ['required', 'integer', 'exists:subjects,id'],
            'lapse_id'      => ['required', 'integer', 'exists:lapses,id'],
            'date'          => ['required', 'date'],
            'status'        => ['required', 'in:present,absent,late,excused'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ]);

        $enrollment = Enrollment::with('section.schoolYear')->findOrFail($data['enrollment_id']);

        $this->authorizeLoad($enrollment->section_id, (int) $data['subject_id']);
        if ($errorResponse = $this->ensureSchoolYearEditable($enrollment->section?->schoolYear, $request)) {
            return $errorResponse;
        }
        $this->authorizeCoordinatedSection($request->user(), $enrollment->section);

        $notes = trim((string) ($data['notes'] ?? ''));
        $data['notes'] = $notes !== '' ? $notes : null;

        $dto = AttendanceDTO::fromArray($data);
        $action->execute($dto);

        return back()->with('success', 'Asistencia actualizada correctamente.');
    }
}
