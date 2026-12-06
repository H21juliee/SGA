<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->string('education_status', 30)->nullable()->after('education_level');
            $table->boolean('has_health_condition')->default(false)->after('occupation');
            $table->string('health_condition_detail', 255)->nullable()->after('has_health_condition');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('mother_id')->nullable()->after('guardian_id')->constrained('guardians')->nullOnDelete();
            $table->foreignId('father_id')->nullable()->after('mother_id')->constrained('guardians')->nullOnDelete();
        });

        Schema::table('student_profiles', function (Blueprint $table) {
            // Representante cuando no es progenitor
            $table->string('representative_reason', 255)->nullable()->after('student_id');
            $table->boolean('has_signed_authorization')->default(false)->after('representative_reason');

            // Estudiante y Familiar
            $table->unsignedSmallInteger('economic_contributors_count')->nullable()->after('family_group_count');
            $table->boolean('extracurricular_has_certificate')->default(false)->after('extracurricular_activities_detail');
            $table->json('interest_groups')->nullable()->after('extracurricular_has_certificate');
            $table->string('indigenous_community', 150)->nullable()->after('uses_canteen');
            $table->boolean('has_indigenous_id')->default(false)->after('indigenous_community');
            $table->boolean('has_relatives_in_school')->default(false)->after('has_indigenous_id');
            $table->string('relatives_in_school_detail', 255)->nullable()->after('has_relatives_in_school');
            $table->string('homework_support_person', 150)->nullable()->after('relatives_in_school_detail');
            $table->boolean('from_integrated_classroom')->default(false)->after('homework_support_person');
            $table->string('integrated_classroom_reason', 255)->nullable()->after('from_integrated_classroom');

            // Salud ampliada
            $table->json('learning_difficulties')->nullable()->after('doctor_visit_frequency');
            $table->string('learning_difficulties_detail', 255)->nullable()->after('learning_difficulties');
            $table->boolean('attends_psychopedagogy')->default(false)->after('learning_difficulties_detail');
            $table->boolean('has_specialist_report')->default(false)->after('attends_psychopedagogy');
            $table->boolean('has_hospital_history')->default(false)->after('has_specialist_report');
            $table->string('hospital_history_number', 100)->nullable()->after('has_hospital_history');
            $table->boolean('has_disability_card')->default(false)->after('hospital_history_number');
            $table->string('disability_card_number', 100)->nullable()->after('has_disability_card');

            // Comunidad ampliada
            $table->string('communal_council_member_name', 150)->nullable()->after('belongs_to_communal_council');
            $table->string('communal_council_phone', 30)->nullable()->after('communal_council_member_name');
            $table->json('social_missions')->nullable()->after('community_institutions');
            $table->string('community_cultural_activities', 255)->nullable()->after('social_missions');
            $table->json('community_facilities')->nullable()->after('community_cultural_activities');

            // Problemas en el Liceo y Observaciones (Paso 6)
            $table->json('school_problems')->nullable()->after('community_facilities');
            $table->string('school_problems_other', 255)->nullable()->after('school_problems');
            $table->text('observations')->nullable()->after('school_problems_other');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'representative_reason',
                'has_signed_authorization',
                'economic_contributors_count',
                'extracurricular_has_certificate',
                'interest_groups',
                'indigenous_community',
                'has_indigenous_id',
                'has_relatives_in_school',
                'relatives_in_school_detail',
                'homework_support_person',
                'from_integrated_classroom',
                'integrated_classroom_reason',
                'learning_difficulties',
                'learning_difficulties_detail',
                'attends_psychopedagogy',
                'has_specialist_report',
                'has_hospital_history',
                'hospital_history_number',
                'has_disability_card',
                'disability_card_number',
                'communal_council_member_name',
                'communal_council_phone',
                'social_missions',
                'community_cultural_activities',
                'community_facilities',
                'school_problems',
                'school_problems_other',
                'observations',
            ]);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mother_id');
            $table->dropConstrainedForeignId('father_id');
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->dropColumn([
                'education_status',
                'has_health_condition',
                'health_condition_detail',
            ]);
        });
    }
};
