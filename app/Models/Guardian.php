<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends Model
{
    use HasFactory;

    protected $fillable = [
        'cedula',
        'first_name',
        'last_name',
        'nationality',
        'birth_place',
        'birth_parish_id',
        'birth_date',
        'education_level',
        'education_status',
        'address',
        'address_parish_id',
        'is_working',
        'work_sector',
        'work_type',
        'occupation',
        'has_health_condition',
        'health_condition_detail',
        'phone',
        'phone_home',
        'email',
        'relationship',
    ];

    protected $casts = [
        'is_working' => 'boolean',
        'has_health_condition' => 'boolean',
        'birth_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'name',
        'full_name',
    ];

    public function getNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function motherStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'mother_id');
    }

    public function fatherStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'father_id');
    }

    public function linkedStudentsCount(): int
    {
        return Student::query()
            ->where(function ($q) {
                $q->where('guardian_id', $this->id)
                  ->orWhere('mother_id', $this->id)
                  ->orWhere('father_id', $this->id);
            })
            ->count();
    }

    public function birthParish(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Parish::class, 'birth_parish_id');
    }

    public function addressParish(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Parish::class, 'address_parish_id');
    }

    public function getFullBirthPlaceAttribute(): ?string
    {
        return \App\Support\BirthPlaceHelper::format($this->birthParish, $this->birth_place);
    }

    public function getFullAddressAttribute(): ?string
    {
        return \App\Support\BirthPlaceHelper::format($this->addressParish, $this->address);
    }
}