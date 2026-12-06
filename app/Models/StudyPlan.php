<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyPlan extends Model
{
    protected $fillable = [
        'code',
        'name',
        'resolution',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('sort_order')->orderBy('name');
    }

    public function schoolYears(): HasMany
    {
        return $this->hasMany(SchoolYear::class);
    }
}
