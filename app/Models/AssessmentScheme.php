<?php

namespace App\Models;

class AssessmentScheme extends UlidModel
{
    protected $table = 'assessment_schemes';

    protected $fillable = ['curriculum_version_id', 'name'];

    protected function casts(): array
    {
        return [];
    }

    public function components(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AssessmentComponent::class, "scheme_id");
    }

    public function curriculumVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }
}
