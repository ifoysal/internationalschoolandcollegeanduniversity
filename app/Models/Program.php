<?php

namespace App\Models;

class Program extends UlidModel
{
    use \App\Models\Concerns\HasSlug;

    protected $table = 'programs';

    protected $fillable = ['campus_id', 'department_id', 'education_level_id', 'curriculum_version_id', 'code', 'slug', 'name_en', 'name_bn', 'duration_terms', 'total_credits', 'status'];

    protected function casts(): array
    {
        return ['duration_terms' => 'integer', 'total_credits' => 'integer'];
    }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function classes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function educationLevel(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function curriculumVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }

    public function promotionPolicies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PromotionPolicy::class);
    }

    public function graduationPolicies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GraduationPolicy::class);
    }
}
