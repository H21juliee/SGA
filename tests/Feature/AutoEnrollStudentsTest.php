<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\Community;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\Enrollments\AutoEnrollStudentsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoEnrollStudentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_balances_gender_and_respects_capacity(): void
    {
        $year = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date'   => '2027-07-15',
            'is_active'  => true,
        ]);

        $grade1 = GradeLevel::create(['name' => '1er Año', 'order_num' => 1]);

        $secA = Section::create(['grade_level_id' => $grade1->id, 'school_year_id' => $year->id, 'name' => 'A', 'capacity' => 4]);
        $secB = Section::create(['grade_level_id' => $grade1->id, 'school_year_id' => $year->id, 'name' => 'B', 'capacity' => 4]);

        $com1 = Community::create(['name' => 'Pueblo Viejo', 'is_active' => true]);
        $com2 = Community::create(['name' => 'Agua de Urao', 'is_active' => true]);

        // 4M + 4F repartidos en 2 comunidades
        for ($i = 1; $i <= 4; $i++) {
            Student::create([
                'first_name'            => "Nino {$i}",
                'last_name'             => 'Prueba',
                'gender'                => 'M',
                'community_id'          => $i <= 2 ? $com1->id : $com2->id,
                'status'                => StudentStatus::REGULAR,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1->id,
            ]);
            Student::create([
                'first_name'            => "Nina {$i}",
                'last_name'             => 'Prueba',
                'gender'                => 'F',
                'community_id'          => $i <= 2 ? $com1->id : $com2->id,
                'status'                => StudentStatus::REGULAR,
                'entry_type'            => 'new',
                'target_grade_level_id' => $grade1->id,
            ]);
        }

        // 1 estudiante extra para probar overflow de capacidad
        Student::create([
            'first_name'            => 'Extra',
            'last_name'             => 'SinCupo',
            'gender'                => 'M',
            'community_id'          => $com1->id,
            'status'                => StudentStatus::REGULAR,
            'entry_type'            => 'new',
            'target_grade_level_id' => $grade1->id,
        ]);

        $service = app(AutoEnrollStudentsService::class);
        $preview = $service->preview($year, $grade1);

        $this->assertSame(9, $preview['total_eligible']);
        $this->assertCount(1, $preview['unassigned']);

        $byId = collect($preview['sections'])->keyBy('id');
        $this->assertCount(4, $byId[$secA->id]['assigned']);
        $this->assertCount(4, $byId[$secB->id]['assigned']);
        $this->assertSame(2, $byId[$secA->id]['male_count']);
        $this->assertSame(2, $byId[$secA->id]['female_count']);
        $this->assertSame(2, $byId[$secB->id]['male_count']);
        $this->assertSame(2, $byId[$secB->id]['female_count']);
    }

    public function test_second_year_keeps_previous_section_and_commits_cleanly(): void
    {
        $prevYear = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date'   => '2026-07-15',
            'is_active'  => false,
        ]);
        $activeYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date'   => '2027-07-15',
            'is_active'  => true,
        ]);

        $grade1 = GradeLevel::create(['name' => '1er Año', 'order_num' => 1]);
        $grade2 = GradeLevel::create(['name' => '2do Año', 'order_num' => 2]);

        $prevSecB = Section::create(['grade_level_id' => $grade1->id, 'school_year_id' => $prevYear->id, 'name' => 'B', 'capacity' => 30]);
        $newSecA = Section::create(['grade_level_id' => $grade2->id, 'school_year_id' => $activeYear->id, 'name' => 'A', 'capacity' => 30]);
        $newSecB = Section::create(['grade_level_id' => $grade2->id, 'school_year_id' => $activeYear->id, 'name' => 'B', 'capacity' => 30]);

        $student = Student::create([
            'first_name'            => 'Luis',
            'last_name'             => 'Promovido',
            'gender'                => 'M',
            'status'                => StudentStatus::REGULAR,
            'entry_type'            => 'new',
            'target_grade_level_id' => $grade1->id,
        ]);

        Enrollment::create([
            'student_id'     => $student->id,
            'section_id'     => $prevSecB->id,
            'school_year_id' => $prevYear->id,
            'status'         => EnrollmentStatus::PROMOTED,
            'enrolled_at'    => now()->subYear(),
        ]);

        $service = app(AutoEnrollStudentsService::class);
        $preview = $service->preview($activeYear, $grade2, true);

        $byId = collect($preview['sections'])->keyBy('id');
        $this->assertCount(0, $byId[$newSecA->id]['assigned']);
        $this->assertCount(1, $byId[$newSecB->id]['assigned']);
        $this->assertSame('Continuidad de sección', $byId[$newSecB->id]['assigned'][0]['reason']);

        $user = User::factory()->create();
        $commit = $service->commit($activeYear, $user, [
            ['student_id' => $student->id, 'section_id' => $newSecB->id],
        ]);

        $this->assertSame(1, $commit['enrolled_count']);
        $this->assertDatabaseHas('enrollments', [
            'student_id'     => $student->id,
            'section_id'     => $newSecB->id,
            'school_year_id' => $activeYear->id,
        ]);
    }
}
