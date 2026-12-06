<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        // Representante cuando no es progenitor
        'representative_reason',
        'has_signed_authorization',
        // Información Adicional
        'lives_with',
        'family_group_count',
        'economic_contributors_count',
        'religion',
        'extracurricular_activities',
        'extracurricular_activities_detail',
        'extracurricular_has_certificate',
        'interest_groups',
        'has_canaima',
        'uses_canteen',
        'indigenous_community',
        'has_indigenous_id',
        'has_relatives_in_school',
        'relatives_in_school_detail',
        'homework_support_person',
        'from_integrated_classroom',
        'integrated_classroom_reason',
        // Información Médica
        'has_medical_condition',
        'medical_condition_detail',
        'has_allergies',
        'allergies_detail',
        'requires_pe_medication',
        'has_medical_certificate',
        'blood_type',
        'height',
        'weight',
        'doctor_visit_frequency',
        'learning_difficulties',
        'learning_difficulties_detail',
        'attends_psychopedagogy',
        'has_specialist_report',
        'has_hospital_history',
        'hospital_history_number',
        'has_disability_card',
        'disability_card_number',
        // Información de Habitación
        'housing_type',
        'housing_tenure',
        'housing_condition',
        'has_water',
        'has_electricity',
        'has_internet',
        'additional_services',
        // Información de Comunidad
        'community_name',
        'belongs_to_communal_council',
        'communal_council_member_name',
        'communal_council_phone',
        'functioning_services',
        'services_quality',
        'community_institutions',
        'social_missions',
        'community_cultural_activities',
        'community_facilities',
        // Problemas en el Liceo y Observaciones
        'school_problems',
        'school_problems_other',
        'observations',
        // Recaudos y Consignación
        'documents_consignment',
    ];

    protected $casts = [
        'has_signed_authorization'        => 'boolean',
        'lives_with'                      => 'array',
        'family_group_count'              => 'integer',
        'economic_contributors_count'     => 'integer',
        'extracurricular_activities'      => 'boolean',
        'extracurricular_has_certificate' => 'boolean',
        'interest_groups'                 => 'array',
        'has_canaima'                     => 'boolean',
        'uses_canteen'                    => 'boolean',
        'has_indigenous_id'               => 'boolean',
        'has_relatives_in_school'         => 'boolean',
        'from_integrated_classroom'       => 'boolean',
        'has_medical_condition'           => 'boolean',
        'has_allergies'                   => 'boolean',
        'requires_pe_medication'          => 'boolean',
        'has_medical_certificate'         => 'boolean',
        'learning_difficulties'           => 'array',
        'attends_psychopedagogy'          => 'boolean',
        'has_specialist_report'           => 'boolean',
        'has_hospital_history'            => 'boolean',
        'has_disability_card'             => 'boolean',
        'has_water'                       => 'boolean',
        'has_electricity'                 => 'boolean',
        'has_internet'                    => 'boolean',
        'belongs_to_communal_council'     => 'boolean',
        'functioning_services'            => 'array',
        'community_institutions'          => 'array',
        'social_missions'                 => 'array',
        'community_facilities'            => 'array',
        'school_problems'                 => 'array',
        'documents_consignment'           => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
