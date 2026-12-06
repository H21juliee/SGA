<?php

declare(strict_types=1);

namespace App\Services\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AutoEnrollStudentsService
{
    /**
     * Genera una propuesta de distribución de estudiantes pendientes por sección
     * priorizando cercanía geográfica (Parroquia -> Comunidad) y paridad M/F.
     *
     * @return array<string, mixed>
     */
    public function preview(SchoolYear $activeYear, GradeLevel $gradeLevel, bool $keepPreviousSection = true): array
    {
        $firstGradeLevelId = GradeLevel::orderBy('order_num')->value('id');
        $isFirstYear = $firstGradeLevelId && (int) $gradeLevel->id === (int) $firstGradeLevelId;

        $sections = Section::query()
            ->where('school_year_id', $activeYear->id)
            ->where('grade_level_id', $gradeLevel->id)
            ->with(['enrollments' => function ($q) use ($activeYear) {
                $q->where('school_year_id', $activeYear->id)
                  ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
                  ->with('student.community');
            }])
            ->orderBy('name')
            ->get();

        $activeEnrolledStudentIds = Enrollment::query()
            ->where('school_year_id', $activeYear->id)
            ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
            ->pluck('student_id');

        $eligibleStudents = Student::active()
            ->with(['community.parish', 'addressParish', 'enrollments.section.gradeLevel'])
            ->whereNotIn('id', $activeEnrolledStudentIds)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->filter(function (Student $student) use ($gradeLevel, $firstGradeLevelId) {
                $eligibleLevelId = $student->resolveEligibleGradeLevelId($firstGradeLevelId ? (int) $firstGradeLevelId : null);
                return $eligibleLevelId === (int) $gradeLevel->id;
            })
            ->values();

        // Estado mutable por sección durante la simulación
        $buckets = [];
        foreach ($sections as $section) {
            $existingMale = 0;
            $existingFemale = 0;
            $communityCounts = [];
            $parishCounts = [];

            foreach ($section->enrollments as $enr) {
                $st = $enr->student;
                if (!$st) {
                    continue;
                }
                if ($st->gender === 'M') {
                    $existingMale++;
                } else {
                    $existingFemale++;
                }
                $cId = $st->community_id ? (int) $st->community_id : 0;
                if ($cId > 0) {
                    $communityCounts[$cId] = ($communityCounts[$cId] ?? 0) + 1;
                }
                $pId = $st->community?->parish_id ?? $st->address_parish_id ?? 0;
                if ($pId > 0) {
                    $parishCounts[(int) $pId] = ($parishCounts[(int) $pId] ?? 0) + 1;
                }
            }

            $buckets[$section->id] = [
                'id'                   => $section->id,
                'name'                 => $section->name,
                'capacity'             => (int) $section->capacity,
                'existing_total'       => $existingMale + $existingFemale,
                'existing_male'        => $existingMale,
                'existing_female'      => $existingFemale,
                'male_count'           => $existingMale,
                'female_count'         => $existingFemale,
                'community_counts'     => $communityCounts,
                'parish_counts'        => $parishCounts,
                'assigned'             => [],
            ];
        }

        $unassigned = [];
        $remaining = collect();

        // 1. Para 2do-5to Año: continuidad automática de sección si el estudiante viene promovido
        if ($keepPreviousSection && !$isFirstYear && !empty($buckets)) {
            $sectionsByName = collect($buckets)->keyBy(fn ($b) => mb_strtoupper(trim($b['name']), 'UTF-8'));

            foreach ($eligibleStudents as $student) {
                $lastEnrollment = $student->enrollments
                    ->filter(fn ($e) => $e->section && $e->status !== EnrollmentStatus::WITHDRAWN)
                    ->sortByDesc('id')
                    ->first();

                $prevSectionName = $lastEnrollment?->section?->name
                    ? mb_strtoupper(trim($lastEnrollment->section->name), 'UTF-8')
                    : null;

                if ($prevSectionName && $sectionsByName->has($prevSectionName)) {
                    $targetId = $sectionsByName->get($prevSectionName)['id'];
                    if ($this->hasFreeCapacity($buckets[$targetId])) {
                        $this->placeStudentInBucket($buckets[$targetId], $student, 'Continuidad de sección');
                        continue;
                    }
                }

                $remaining->push($student);
            }
        } else {
            $remaining = $eligibleStudents;
        }

        // 2. Agrupar restantes por Parroquia -> Comunidad (clusters más grandes primero)
        $groupedByCommunity = $remaining
            ->groupBy(function (Student $s) {
                $pId = (int) ($s->community?->parish_id ?? $s->address_parish_id ?? 0);
                $cId = (int) ($s->community_id ?? 0);
                return "{$pId}|{$cId}";
            })
            ->sortByDesc(fn ($group) => $group->count());

        // Intercalar M / F dentro de cada comunidad para mantener paridad
        $orderedQueue = collect();
        foreach ($groupedByCommunity as $group) {
            $males = $group->filter(fn (Student $s) => $s->gender === 'M')->values();
            $females = $group->filter(fn (Student $s) => $s->gender !== 'M')->values();
            $max = max($males->count(), $females->count());

            for ($i = 0; $i < $max; $i++) {
                if (isset($males[$i])) {
                    $orderedQueue->push($males[$i]);
                }
                if (isset($females[$i])) {
                    $orderedQueue->push($females[$i]);
                }
            }
        }

        // 3. Asignar cada estudiante a la mejor sección disponible
        foreach ($orderedQueue as $student) {
            $bestSectionId = $this->pickBestSection($buckets, $student);
            if ($bestSectionId === null) {
                $unassigned[] = $this->serializeStudent($student, 'Sin cupo disponible');
                continue;
            }
            $this->placeStudentInBucket($buckets[$bestSectionId], $student, 'Afinidad y paridad');
        }

        $resultSections = array_values(array_map(function (array $b) {
            unset($b['community_counts'], $b['parish_counts']);
            return $b;
        }, $buckets));

        return [
            'grade_level' => [
                'id'   => $gradeLevel->id,
                'name' => $gradeLevel->name,
            ],
            'is_first_year'  => (bool) $isFirstYear,
            'total_eligible' => $eligibleStudents->count(),
            'sections'       => $resultSections,
            'unassigned'     => $unassigned,
        ];
    }

    /**
     * Confirma y guarda en BD las asignaciones aprobadas dentro de una transacción.
     *
     * @param  array<int, array{student_id: int, section_id: int}>  $assignments
     * @return array{enrolled_count: int, skipped: array<int, string>}
     */
    public function commit(SchoolYear $activeYear, User $user, array $assignments): array
    {
        $isCoordinator = $user->isYearCoordinatorOnly();
        $coordinatedIds = $isCoordinator ? $user->coordinatedGradeLevelIds($activeYear->id) : [];
        $firstGradeLevelId = GradeLevel::orderBy('order_num')->value('id');

        return DB::transaction(function () use ($activeYear, $isCoordinator, $coordinatedIds, $firstGradeLevelId, $assignments) {
            $enrolledCount = 0;
            $skipped = [];

            foreach ($assignments as $item) {
                $sectionId = (int) $item['section_id'];
                $studentId = (int) $item['student_id'];

                $section = Section::lockForUpdate()->find($sectionId);
                if (!$section || (int) $section->school_year_id !== (int) $activeYear->id) {
                    $skipped[] = "Sección #{$sectionId} inválida para el año activo.";
                    continue;
                }

                if ($isCoordinator && !in_array((int) $section->grade_level_id, $coordinatedIds, true)) {
                    $skipped[] = "Sin permisos de coordinación para la sección {$section->name}.";
                    continue;
                }

                $currentCount = Enrollment::where('section_id', $section->id)
                    ->where('school_year_id', $activeYear->id)
                    ->where('status', '!=', EnrollmentStatus::WITHDRAWN->value)
                    ->count();

                if ($currentCount >= (int) $section->capacity) {
                    $skipped[] = "Sección {$section->name} alcanzó su capacidad máxima ({$section->capacity}).";
                    continue;
                }

                $student = Student::with('enrollments.section.gradeLevel')->lockForUpdate()->find($studentId);
                if (!$student || $student->status !== StudentStatus::REGULAR) {
                    $skipped[] = "Estudiante #{$studentId} no está activo.";
                    continue;
                }

                $eligibleLevelId = $student->resolveEligibleGradeLevelId($firstGradeLevelId ? (int) $firstGradeLevelId : null);
                if ($eligibleLevelId && (int) $section->grade_level_id !== (int) $eligibleLevelId) {
                    $skipped[] = "{$student->full_name} no corresponde al año de la sección {$section->name}.";
                    continue;
                }

                $existing = Enrollment::where('student_id', $student->id)
                    ->where('school_year_id', $activeYear->id)
                    ->first();

                if ($existing && $existing->status !== EnrollmentStatus::WITHDRAWN) {
                    continue;
                }

                if ($existing && $existing->status === EnrollmentStatus::WITHDRAWN) {
                    $existing->update([
                        'section_id'  => $section->id,
                        'status'      => EnrollmentStatus::ACTIVE,
                        'enrolled_at' => now(),
                    ]);
                } else {
                    Enrollment::create([
                        'student_id'     => $student->id,
                        'section_id'     => $section->id,
                        'school_year_id' => $activeYear->id,
                        'status'         => EnrollmentStatus::ACTIVE,
                        'enrolled_at'    => now(),
                    ]);
                }

                $enrolledCount++;
            }

            return [
                'enrolled_count' => $enrolledCount,
                'skipped'        => $skipped,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $bucket
     */
    private function hasFreeCapacity(array $bucket): bool
    {
        return ($bucket['existing_total'] + count($bucket['assigned'])) < $bucket['capacity'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     */
    private function pickBestSection(array $buckets, Student $student): ?int
    {
        $bestId = null;
        $bestScore = -INF;

        $cId = (int) ($student->community_id ?? 0);
        $pId = (int) ($student->community?->parish_id ?? $student->address_parish_id ?? 0);
        $isMale = $student->gender === 'M';

        foreach ($buckets as $secId => $b) {
            if (!$this->hasFreeCapacity($b)) {
                continue;
            }

            $total = $b['existing_total'] + count($b['assigned']);
            $sameCommunityBonus = ($cId > 0 && ($b['community_counts'][$cId] ?? 0) > 0) ? 4.5 : 0.0;
            $sameParishBonus = ($sameCommunityBonus === 0.0 && $pId > 0 && ($b['parish_counts'][$pId] ?? 0) > 0) ? 1.8 : 0.0;

            $genderCount = $isMale ? $b['male_count'] : $b['female_count'];
            $otherCount = $isMale ? $b['female_count'] : $b['male_count'];
            $imbalance = $genderCount - $otherCount;

            $score = ($sameCommunityBonus + $sameParishBonus)
                - ($total * 1.4)
                - (max(0, $imbalance) * 3.2)
                - ($genderCount * 1.2);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = (int) $secId;
            }
        }

        return $bestId;
    }

    /**
     * @param  array<string, mixed>  $bucket
     */
    private function placeStudentInBucket(array &$bucket, Student $student, string $reason): void
    {
        if ($student->gender === 'M') {
            $bucket['male_count']++;
        } else {
            $bucket['female_count']++;
        }

        $cId = (int) ($student->community_id ?? 0);
        if ($cId > 0) {
            $bucket['community_counts'][$cId] = ($bucket['community_counts'][$cId] ?? 0) + 1;
        }

        $pId = (int) ($student->community?->parish_id ?? $student->address_parish_id ?? 0);
        if ($pId > 0) {
            $bucket['parish_counts'][$pId] = ($bucket['parish_counts'][$pId] ?? 0) + 1;
        }

        $bucket['assigned'][] = $this->serializeStudent($student, $reason);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeStudent(Student $student, string $reason): array
    {
        return [
            'id'             => $student->id,
            'full_name'      => $student->full_name,
            'cedula'         => $student->cedula,
            'gender'         => $student->gender,
            'community_id'   => $student->community_id,
            'community_name' => $student->community?->name ?? 'Sin comunidad',
            'parish_id'      => $student->community?->parish_id ?? $student->address_parish_id,
            'reason'         => $reason,
        ];
    }
}
