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
        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('resolution')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignId('study_plan_id')
                ->nullable()
                ->after('grade_level_id')
                ->constrained('study_plans')
                ->nullOnDelete();
            $table->unsignedTinyInteger('weekly_hours')->default(4)->after('weight');
            $table->unsignedSmallInteger('sort_order')->default(1)->after('weekly_hours');
            $table->boolean('affects_promotion')->default(true)->after('grading_type');
            $table->boolean('is_mandatory')->default(true)->after('affects_promotion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('study_plan_id');
            $table->dropColumn(['weekly_hours', 'sort_order', 'affects_promotion', 'is_mandatory']);
        });

        Schema::dropIfExists('study_plans');
    }
};
