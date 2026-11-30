<?php

namespace App\Models;

class CurriculumSubject extends UlidModel
{
    protected $table = 'curriculum_subjects';

    protected $fillable = ['curriculum_version_id', 'subject_id', 'education_level_id', 'is_compulsory', 'credit_hours', 'full_marks'];

    protected function casts(): array
    {
        return ['is_compulsory' => 'boolean', 'credit_hours' => 'decimal:1', 'full_marks' => 'decimal:2'];
    }

    public function curriculumVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }

    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function educationLevel(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }
}