<?php

declare(strict_types=1);

namespace App\Actions\Students;

use App\Models\GradeLevel;
use App\Models\Student;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

final class SaveStudentAction
{
    /**
     * Guarda o actualiza un estudiante junto con su ficha de perfil socioeducativo/médico.
     */
    public function execute(array $data, ?Student $student = null): Student
    {
        return DB::transaction(function () use ($data, $student) {
            $firstGradeLevelId = GradeLevel::orderBy('order_num')->value('id');
            $entryType = $data['entry_type'] ?? ($student?->entry_type ?? 'new');

            $targetGradeLevelId = isset($data['target_grade_level_id']) && $data['target_grade_level_id'] !== ''
                ? (int) $data['target_grade_level_id']
                : ($student?->target_grade_level_id ?? $firstGradeLevelId);

            // Si es nuevo ingreso regular (no traslado) y aún no tiene matrículas previas, forzar 1er Año
            if ($entryType === 'new' && (!$student || !$student->enrollments()->exists()) && $firstGradeLevelId) {
                $targetGradeLevelId = (int) $firstGradeLevelId;
            }

            // 1. Extraer campos propios de students
            $studentData = [
                'first_name'            => $data['first_name'],
                'last_name'             => $data['last_name'],
                'cedula'                => $data['cedula'] ?? null,
                'nationality'           => $data['nationality'] ?? 'V',
                'birth_date'            => $data['birth_date'] ?? null,
                'birth_place'           => $data['birth_place'] ?? null,
                'birth_parish_id'       => $data['birth_parish_id'] ?? null,
                'gender'                => $data['gender'],
                'address'               => $data['address'] ?? null,
                'address_parish_id'     => $data['address_parish_id'] ?? null,
                'community_id'          => $data['community_id'] ?? null,
                'email'                 => $data['email'] ?? null,
                'phone_home'            => $data['phone_home'] ?? null,
                'phone_mobile'          => $data['phone_mobile'] ?? null,
                'guardian_id'           => $data['guardian_id'] ?? null,
                'mother_id'             => $data['mother_id'] ?? ($student?->mother_id ?? null),
                'father_id'             => $data['father_id'] ?? ($student?->father_id ?? null),
                'entry_type'            => $entryType,
                'target_grade_level_id' => $targetGradeLevelId,
                'origin_school'         => $entryType === 'transfer' ? ($data['origin_school'] ?? null) : null,
            ];

            if (isset($data['status'])) {
                $studentData['status'] = $data['status'];
            }

            if ($student) {
                $student->update($studentData);
            } else {
                $student = Student::create($studentData);
            }

            // 2. Extraer campos de student_profiles (pueden venir anidados en 'profile' o planos)
            $rawProfile = $data['profile'] ?? $data;

            $profileData = [
                // Representante cuando no es progenitor
                'representative_reason'              => $rawProfile['representative_reason'] ?? null,
                'has_signed_authorization'           => (bool) ($rawProfile['has_signed_authorization'] ?? false),

                // Adicional
                'lives_with'                         => $rawProfile['lives_with'] ?? [],
                'family_group_count'                 => isset($rawProfile['family_group_count']) && $rawProfile['family_group_count'] !== '' ? (int) $rawProfile['family_group_count'] : null,
                'economic_contributors_count'        => isset($rawProfile['economic_contributors_count']) && $rawProfile['economic_contributors_count'] !== '' ? (int) $rawProfile['economic_contributors_count'] : null,
                'religion'                           => $rawProfile['religion'] ?? null,
                'extracurricular_activities'         => (bool) ($rawProfile['extracurricular_activities'] ?? false),
                'extracurricular_activities_detail'  => ($rawProfile['extracurricular_activities'] ?? false) ? ($rawProfile['extracurricular_activities_detail'] ?? null) : null,
                'extracurricular_has_certificate'    => (bool) ($rawProfile['extracurricular_has_certificate'] ?? false),
                'interest_groups'                    => $rawProfile['interest_groups'] ?? [],
                'has_canaima'                        => (bool) ($rawProfile['has_canaima'] ?? false),
                'uses_canteen'                       => (bool) ($rawProfile['uses_canteen'] ?? false),
                'indigenous_community'               => $rawProfile['indigenous_community'] ?? null,
                'has_indigenous_id'                  => (bool) ($rawProfile['has_indigenous_id'] ?? false),
                'has_relatives_in_school'            => (bool) ($rawProfile['has_relatives_in_school'] ?? false),
                'relatives_in_school_detail'         => ($rawProfile['has_relatives_in_school'] ?? false) ? ($rawProfile['relatives_in_school_detail'] ?? null) : null,
                'homework_support_person'            => $rawProfile['homework_support_person'] ?? null,
                'from_integrated_classroom'          => (bool) ($rawProfile['from_integrated_classroom'] ?? false),
                'integrated_classroom_reason'        => ($rawProfile['from_integrated_classroom'] ?? false) ? ($rawProfile['integrated_classroom_reason'] ?? null) : null,

                // Médica
                'has_medical_condition'              => (bool) ($rawProfile['has_medical_condition'] ?? false),
                'medical_condition_detail'           => ($rawProfile['has_medical_condition'] ?? false) ? ($rawProfile['medical_condition_detail'] ?? null) : null,
                'has_allergies'                      => (bool) ($rawProfile['has_allergies'] ?? false),
                'allergies_detail'                   => ($rawProfile['has_allergies'] ?? false) ? ($rawProfile['allergies_detail'] ?? null) : null,
                'requires_pe_medication'             => (bool) ($rawProfile['requires_pe_medication'] ?? false),
                'has_medical_certificate'            => (bool) ($rawProfile['has_medical_certificate'] ?? false),
                'blood_type'                         => $rawProfile['blood_type'] ?? null,
                'height'                             => $rawProfile['height'] ?? null,
                'weight'                             => $rawProfile['weight'] ?? null,
                'doctor_visit_frequency'             => $rawProfile['doctor_visit_frequency'] ?? null,
                'learning_difficulties'              => $rawProfile['learning_difficulties'] ?? [],
                'learning_difficulties_detail'       => $rawProfile['learning_difficulties_detail'] ?? null,
                'attends_psychopedagogy'             => (bool) ($rawProfile['attends_psychopedagogy'] ?? false),
                'has_specialist_report'              => (bool) ($rawProfile['has_specialist_report'] ?? false),
                'has_hospital_history'               => (bool) ($rawProfile['has_hospital_history'] ?? false),
                'hospital_history_number'            => ($rawProfile['has_hospital_history'] ?? false) ? ($rawProfile['hospital_history_number'] ?? null) : null,
                'has_disability_card'                => (bool) ($rawProfile['has_disability_card'] ?? false),
                'disability_card_number'             => ($rawProfile['has_disability_card'] ?? false) ? ($rawProfile['disability_card_number'] ?? null) : null,

                // Habitación
                'housing_type'                       => $rawProfile['housing_type'] ?? null,
                'housing_tenure'                     => $rawProfile['housing_tenure'] ?? null,
                'housing_condition'                  => $rawProfile['housing_condition'] ?? null,
                'has_water'                          => (bool) ($rawProfile['has_water'] ?? false),
                'has_electricity'                    => (bool) ($rawProfile['has_electricity'] ?? false),
                'has_internet'                       => (bool) ($rawProfile['has_internet'] ?? false),
                'additional_services'                => $rawProfile['additional_services'] ?? null,

                // Comunidad
                'community_name'                     => $rawProfile['community_name'] ?? null,
                'belongs_to_communal_council'        => (bool) ($rawProfile['belongs_to_communal_council'] ?? false),
                'communal_council_member_name'       => $rawProfile['communal_council_member_name'] ?? null,
                'communal_council_phone'             => $rawProfile['communal_council_phone'] ?? null,
                'functioning_services'               => $rawProfile['functioning_services'] ?? [],
                'services_quality'                   => $rawProfile['services_quality'] ?? null,
                'community_institutions'             => $rawProfile['community_institutions'] ?? [],
                'social_missions'                    => $rawProfile['social_missions'] ?? [],
                'community_cultural_activities'      => $rawProfile['community_cultural_activities'] ?? null,
                'community_facilities'               => $rawProfile['community_facilities'] ?? [],

                // Problemas en el Liceo y Observaciones
                'school_problems'                    => $rawProfile['school_problems'] ?? [],
                'school_problems_other'              => $rawProfile['school_problems_other'] ?? null,
                'observations'                       => $rawProfile['observations'] ?? null,

                // Recaudos
                'documents_consignment'              => $rawProfile['documents_consignment'] ?? [],
            ];

            $student->profile()->updateOrCreate(
                ['student_id' => $student->id],
                $profileData
            );

            return $student->load(['profile', 'guardian', 'mother', 'father', 'community']);
        });
    }
}
