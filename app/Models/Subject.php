<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'name',
        'code',
        'grade_level_id',
        'study_plan_id',
        'weight',
        'weekly_hours',
        'sort_order',
        'grading_type',
        'affects_promotion',
        'is_mandatory',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'weekly_hours' => 'integer',
        'sort_order' => 'integer',
        'affects_promotion' => 'boolean',
        'is_mandatory' => 'boolean',
    ];

    public function isQualitative(): bool
    {
        return $this->grading_type === 'qualitative';
    }

    /* ---- Relations ---- */

    public function studyPlan(): BelongsTo
    {
        return $this->belongsTo(StudyPlan::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function academicLoads(): HasMany
    {
        return $this->hasMany(AcademicLoad::class);
    }
}
