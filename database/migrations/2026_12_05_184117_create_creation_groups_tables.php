<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('creation_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained('school_years')->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->timestamps();

            $table->unique(['school_year_id', 'grade_level_id', 'name'], 'uq_creation_groups_year_grade_name');
        });

        Schema::create('creation_group_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creation_group_id')->constrained('creation_groups')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['creation_group_id', 'enrollment_id'], 'uq_creation_group_enrollment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creation_group_enrollments');
        Schema::dropIfExists('creation_groups');
    }
};
