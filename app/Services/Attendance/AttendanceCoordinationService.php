<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\AcademicLoad;
use App\Models\Attendance;
use App\Models\AttendanceLock;
use App\Models\GradeLevel;
use App\Models\Lapse;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;

final class AttendanceCoordinationService
{
    /**
     * Construye el resumen de carga diaria y el detallado de inasistencias
     * para Coordinación y Administración.
     *
     * @param  array{date?: ?string, grade_level_id?: ?string, section_id?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function build(User $user, SchoolYear $selectedYear, array $filters = []): array
    {
        $isCoordinator = $user->isYearCoordinatorOnly();
        $coordinatedIds = $isCoordinator ? $user->coordinatedGradeLevelIds($selectedYear->id) : [];

        $date = !empty($filters['date']) ? (string) $filters['date'] : now()->toDateString();
        $gradeLevelId = !empty($filters['grade_level_id']) ? (int) $filters['grade_level_id'] : null;
        $sectionId = !empty($filters['section_id']) ? (int) $filters['section_id'] : null;

        if ($isCoordinator && (!$gradeLevelId || !in_array($gradeLevelId, $coordinatedIds, true))) {
            $gradeLevelId = $coordinatedIds[0] ?? null;
        }

        $gradeLevelsQuery = GradeLevel::orderBy('order_num');
        if ($isCoordinator) {
            $gradeLevelsQuery->whereIn('id', $coordinatedIds);
        }
        $gradeLevels = $gradeLevelsQuery->get(['id', 'name', 'order_num']);

        $sectionsQuery = Section::query()
            ->where('school_year_id', $selectedYear->id)
            ->with('gradeLevel:id,name,order_num')
            ->orderBy('name');

        if ($isCoordinator) {
            $sectionsQuery->whereIn('grade_level_id', $coordinatedIds);
        }
        if ($gradeLevelId) {
            $sectionsQuery->where('grade_level_id', $gradeLevelId);
        }
        $allSections = $sectionsQuery->get(['id', 'name', 'grade_level_id']);

        if ($sectionId && !$allSections->contains('id', $sectionId)) {
            $sectionId = null;
        }

        $activeLapse = $selectedYear->lapses->firstWhere('status', 'open')
            ?? $selectedYear->lapses->first();

        // 1. Cargas académicas en alcance (Sección + Materia + Docente)
        $loadsQuery = AcademicLoad::query()
            ->where('school_year_id', $selectedYear->id)
            ->with(['section.gradeLevel:id,name,order_num', 'subject:id,name', 'teacher:id,name'])
            ->whereHas('section', function ($q) use ($isCoordinator, $coordinatedIds, $gradeLevelId, $sectionId) {
                if ($isCoordinator) {
                    $q->whereIn('grade_level_id', $coordinatedIds);
                }
                if ($gradeLevelId) {
                    $q->where('grade_level_id', $gradeLevelId);
                }
                if ($sectionId) {
                    $q->where('id', $sectionId);
                }
            });

        $loads = $loadsQuery->get()
            ->sortBy(fn (AcademicLoad $l) => sprintf(
                '%03d-%s-%s',
                $l->section?->gradeLevel?->order_num ?? 0,
                $l->section?->name ?? '',
                $l->subject?->name ?? ''
            ))
            ->values();

        // 2. Asistencias de la fecha seleccionada dentro de las secciones en alcance
        $sectionIds = $loads->pluck('section_id')->unique()->values();

        $dayAttendances = Attendance::query()
            ->whereDate('date', $date)
            ->whereHas('enrollment', fn ($q) => $q->where('school_year_id', $selectedYear->id)
                ->when($sectionIds->isNotEmpty(), fn ($sq) => $sq->whereIn('section_id', $sectionIds))
            )
            ->with([
                'enrollment.student:id,first_name,last_name,cedula',
                'enrollment.section.gradeLevel:id,name',
                'subject:id,name',
            ])
            ->get();

        // Agrupar por section_id|subject_id para estado de carga y cierres de sesión
        $groupedByLoad = $dayAttendances->groupBy(function (Attendance $att) {
            return ($att->enrollment?->section_id ?? 0) . '|' . $att->subject_id;
        });

        $locksByLoad = AttendanceLock::query()
            ->whereDate('date', $date)
            ->when($sectionIds->isNotEmpty(), fn ($q) => $q->whereIn('section_id', $sectionIds))
            ->get()
            ->keyBy(fn (AttendanceLock $lock) => "{$lock->section_id}|{$lock->subject_id}");

        $loadSummary = $loads->map(function (AcademicLoad $load) use ($groupedByLoad, $locksByLoad, $activeLapse) {
            $key = "{$load->section_id}|{$load->subject_id}";
            $records = $groupedByLoad->get($key, collect());
            $lock = $locksByLoad->get($key);

            $present = $records->where('status', AttendanceStatus::PRESENT)->count();
            $absent = $records->where('status', AttendanceStatus::ABSENT)->count();
            $late = $records->where('status', AttendanceStatus::LATE)->count();
            $excused = $records->where('status', AttendanceStatus::EXCUSED)->count();

            return [
                'id'              => $load->id,
                'section_id'      => $load->section_id,
                'section_name'    => $load->section?->name ?? '—',
                'grade_level'     => $load->section?->gradeLevel?->name ?? '—',
                'subject_id'      => $load->subject_id,
                'subject_name'    => $load->subject?->name ?? '—',
                'teacher_name'    => $load->teacher?->name ?? 'Sin docente asignado',
                'active_lapse_id' => $activeLapse?->id,
                'loaded'          => $records->isNotEmpty(),
                'is_locked'       => (bool) $lock,
                'session_note'    => $lock?->notes,
                'total'           => $records->count(),
                'present'         => $present,
                'absent'          => $absent,
                'late'            => $late,
                'excused'         => $excused,
            ];
        })->values();

        // 3. Detallado de inasistencias (todo lo distinto a Presente en la fecha)
        $nonPresent = $dayAttendances
            ->filter(fn (Attendance $att) => $att->status !== AttendanceStatus::PRESENT)
            ->values();

        $lapseCountsByEnrollment = [];
        if ($activeLapse && $nonPresent->isNotEmpty()) {
            $enrollmentIds = $nonPresent->pluck('enrollment_id')->unique()->values();
            $lapseCountsByEnrollment = Attendance::query()
                ->whereIn('enrollment_id', $enrollmentIds)
                ->where('lapse_id', $activeLapse->id)
                ->where('status', AttendanceStatus::ABSENT->value)
                ->selectRaw('enrollment_id, COUNT(*) as total')
                ->groupBy('enrollment_id')
                ->pluck('total', 'enrollment_id')
                ->toArray();
        }

        $absencesDetail = $nonPresent
            ->map(function (Attendance $att) use ($lapseCountsByEnrollment) {
                $student = $att->enrollment?->student;
                $section = $att->enrollment?->section;

                return [
                    'id'                   => $att->id,
                    'student_id'           => $student?->id,
                    'student_name'         => $student?->full_name ?? 'Estudiante',
                    'student_cedula'       => $student?->cedula,
                    'grade_level_name'     => $section?->gradeLevel?->name ?? '—',
                    'section_id'           => $section?->id,
                    'section_name'         => $section?->name ?? '—',
                    'subject_id'           => $att->subject_id,
                    'subject_name'         => $att->subject?->name ?? '—',
                    'status'               => $att->status->value,
                    'status_label'         => $att->status->label(),
                    'status_color'         => $att->status->color(),
                    'notes'                => $att->notes,
                    'lapse_absences_count' => (int) ($lapseCountsByEnrollment[$att->enrollment_id] ?? 0),
                ];
            })
            ->sortBy('student_name')
            ->values();

        return [
            'isCoordinator'  => $isCoordinator,
            'filters'        => [
                'date'           => $date,
                'grade_level_id' => $gradeLevelId ? (string) $gradeLevelId : '',
                'section_id'     => $sectionId ? (string) $sectionId : '',
            ],
            'gradeLevels'    => $gradeLevels,
            'allSections'    => $allSections,
            'loadSummary'    => $loadSummary,
            'absencesDetail' => $absencesDetail,
            'kpis'           => [
                'total_loads'   => $loadSummary->count(),
                'loaded_count'  => $loadSummary->where('loaded', true)->count(),
                'pending_count' => $loadSummary->where('loaded', false)->count(),
                'absent_count'  => $nonPresent->where('status', AttendanceStatus::ABSENT)->count(),
                'late_count'    => $nonPresent->where('status', AttendanceStatus::LATE)->count(),
                'excused_count' => $nonPresent->where('status', AttendanceStatus::EXCUSED)->count(),
            ],
        ];
    }

    /**
     * Resumen ligero de materias (acordeones cerrados) para el modo Consolidado por Lapso.
     *
     * @param  array{lapse_id?: ?string, grade_level_id?: ?string, section_id?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function buildLapseSummary(User $user, SchoolYear $selectedYear, array $filters = []): array
    {
        $isCoordinator = $user->isYearCoordinatorOnly();
        $coordinatedIds = $isCoordinator ? $user->coordinatedGradeLevelIds($selectedYear->id) : [];

        $gradeLevelId = !empty($filters['grade_level_id']) ? (int) $filters['grade_level_id'] : null;
        if ($isCoordinator && (!$gradeLevelId || !in_array($gradeLevelId, $coordinatedIds, true))) {
            $gradeLevelId = $coordinatedIds[0] ?? null;
        }

        $gradeLevelsQuery = GradeLevel::orderBy('order_num');
        if ($isCoordinator) {
            $gradeLevelsQuery->whereIn('id', $coordinatedIds);
        }
        $gradeLevels = $gradeLevelsQuery->get(['id', 'name', 'order_num']);

        $sectionsQuery = Section::query()
            ->where('school_year_id', $selectedYear->id)
            ->with('gradeLevel:id,name,order_num')
            ->orderBy('name');

        if ($isCoordinator) {
            $sectionsQuery->whereIn('grade_level_id', $coordinatedIds);
        }
        if ($gradeLevelId) {
            $sectionsQuery->where('grade_level_id', $gradeLevelId);
        }
        $allSections = $sectionsQuery->get(['id', 'name', 'grade_level_id'])
            ->sortBy(fn (Section $s) => sprintf('%03d-%s', $s->gradeLevel?->order_num ?? 0, $s->name))
            ->values();

        $sectionId = !empty($filters['section_id']) ? (int) $filters['section_id'] : null;
        if (!$gradeLevelId || !$sectionId || !$allSections->contains('id', $sectionId)) {
            $sectionId = null;
        }

        $lapses = $selectedYear->lapses->sortBy('id')->values();
        $lapseId = !empty($filters['lapse_id']) ? (int) $filters['lapse_id'] : null;
        $selectedLapse = ($lapseId ? $lapses->firstWhere('id', $lapseId) : null)
            ?? $lapses->firstWhere('status', 'open')
            ?? $lapses->first();

        $sectionIds = $sectionId
            ? collect([$sectionId])
            : $allSections->pluck('id')->values();

        $subjects = collect();
        if ($sectionIds->isNotEmpty() && $selectedLapse) {
            $loads = AcademicLoad::query()
                ->where('school_year_id', $selectedYear->id)
                ->whereIn('section_id', $sectionIds)
                ->with(['section.gradeLevel:id,name,order_num', 'subject:id,name', 'teacher:id,name'])
                ->get()
                ->sortBy(fn (AcademicLoad $l) => sprintf(
                    '%03d-%s-%s',
                    $l->section?->gradeLevel?->order_num ?? 0,
                    $l->section?->name ?? '',
                    $l->subject?->name ?? ''
                ))
                ->values();

            // Conteos agrupados por sección, materia y estado en una sola consulta SQL
            $aggregates = Attendance::query()
                ->join('enrollments', 'enrollments.id', '=', 'attendances.enrollment_id')
                ->where('attendances.lapse_id', $selectedLapse->id)
                ->where('enrollments.school_year_id', $selectedYear->id)
                ->whereIn('enrollments.section_id', $sectionIds)
                ->selectRaw('enrollments.section_id as sec_id, attendances.subject_id, attendances.status, COUNT(*) as total')
                ->groupBy('enrollments.section_id', 'attendances.subject_id', 'attendances.status')
                ->get()
                ->groupBy(fn ($r) => $r->sec_id . '|' . $r->subject_id);

            $datesByLoad = Attendance::query()
                ->join('enrollments', 'enrollments.id', '=', 'attendances.enrollment_id')
                ->where('attendances.lapse_id', $selectedLapse->id)
                ->where('enrollments.school_year_id', $selectedYear->id)
                ->whereIn('enrollments.section_id', $sectionIds)
                ->selectRaw('enrollments.section_id as sec_id, attendances.subject_id, COUNT(DISTINCT attendances.date) as dates_count')
                ->groupBy('enrollments.section_id', 'attendances.subject_id')
                ->get()
                ->mapWithKeys(fn ($r) => [$r->sec_id . '|' . $r->subject_id => (int) $r->dates_count]);

            $subjects = $loads->map(function (AcademicLoad $load) use ($aggregates, $datesByLoad, $selectedLapse) {
                $key = $load->section_id . '|' . $load->subject_id;
                $rows = $aggregates->get($key, collect());
                $countFor = fn (string $st) => (int) ($rows->firstWhere('status', $st)?->total ?? 0);

                return [
                    'academic_load_id' => $load->id,
                    'section_id'       => $load->section_id,
                    'section_name'     => $load->section?->name ?? '—',
                    'grade_level'      => $load->section?->gradeLevel?->name ?? '—',
                    'subject_id'       => $load->subject_id,
                    'subject_name'     => $load->subject?->name ?? '—',
                    'teacher_name'     => $load->teacher?->name ?? 'Sin docente asignado',
                    'lapse_id'         => $selectedLapse->id,
                    'dates_count'      => (int) ($datesByLoad[$key] ?? 0),
                    'present'          => $countFor(AttendanceStatus::PRESENT->value),
                    'absent'           => $countFor(AttendanceStatus::ABSENT->value),
                    'late'             => $countFor(AttendanceStatus::LATE->value),
                    'excused'          => $countFor(AttendanceStatus::EXCUSED->value),
                ];
            })->values();
        }

        return [
            'mode'          => 'lapse',
            'isCoordinator' => $isCoordinator,
            'filters'       => [
                'lapse_id'       => $selectedLapse ? (string) $selectedLapse->id : '',
                'grade_level_id' => $gradeLevelId ? (string) $gradeLevelId : '',
                'section_id'     => $sectionId ? (string) $sectionId : '',
            ],
            'lapses'      => $lapses->map(fn (Lapse $l) => [
                'id'     => $l->id,
                'name'   => $l->name,
                'status' => $l->status,
            ]),
            'gradeLevels' => $gradeLevels,
            'allSections' => $allSections,
            'subjects'    => $subjects,
        ];
    }

    /**
     * Detalle bajo demanda (Estudiantes × Fechas + Novedades) al abrir un acordeón de materia.
     *
     * @return array<string, mixed>
     */
    public function getSubjectLapseDetail(Section $section, Subject $subject, Lapse $lapse): array
    {
        $enrollments = $section->enrollments()
            ->where('school_year_id', $section->school_year_id)
            ->active()
            ->with([
                'student:id,first_name,last_name,cedula',
                'attendances' => fn ($q) => $q
                    ->where('subject_id', $subject->id)
                    ->where('lapse_id', $lapse->id)
                    ->orderBy('date'),
            ])
            ->get()
            ->sortBy(fn ($e) => ($e->student?->last_name ?? '') . ' ' . ($e->student?->first_name ?? ''))
            ->values();

        $dates = $enrollments
            ->flatMap(fn ($e) => $e->attendances->map(fn (Attendance $a) => $a->date->format('Y-m-d')))
            ->unique()
            ->sort()
            ->values();

        $novelties = [];
        $students = $enrollments->map(function ($enr) use (&$novelties) {
            $statuses = [];
            $present = 0;
            $absent = 0;
            $late = 0;
            $excused = 0;

            foreach ($enr->attendances as $att) {
                $d = $att->date->format('Y-m-d');
                $stVal = $att->status->value;
                $statuses[$d] = [
                    'status' => $stVal,
                    'notes'  => $att->notes,
                ];

                if ($att->status === AttendanceStatus::PRESENT) {
                    $present++;
                } else {
                    if ($att->status === AttendanceStatus::ABSENT) {
                        $absent++;
                    } elseif ($att->status === AttendanceStatus::LATE) {
                        $late++;
                    } elseif ($att->status === AttendanceStatus::EXCUSED) {
                        $excused++;
                    }

                    $novelties[] = [
                        'id'             => $att->id,
                        'date'           => $d,
                        'student_id'     => $enr->student?->id,
                        'student_name'   => $enr->student?->full_name ?? 'Estudiante',
                        'student_cedula' => $enr->student?->cedula,
                        'status'         => $stVal,
                        'status_label'   => $att->status->label(),
                        'notes'          => $att->notes,
                    ];
                }
            }

            return [
                'enrollment_id' => $enr->id,
                'student_id'    => $enr->student?->id,
                'full_name'     => $enr->student?->full_name ?? 'Estudiante',
                'cedula'        => $enr->student?->cedula,
                'statuses'      => $statuses,
                'present'       => $present,
                'absent'        => $absent,
                'late'          => $late,
                'excused'       => $excused,
            ];
        })->values();

        usort($novelties, fn ($a, $b) => strcmp($b['date'], $a['date']) ?: strcmp($a['student_name'], $b['student_name']));

        return [
            'dates'     => $dates,
            'students'  => $students,
            'novelties' => $novelties,
        ];
    }
}
