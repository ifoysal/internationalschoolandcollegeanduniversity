<?php

namespace App\Models;

class GradingScale extends UlidModel
{
    protected $table = 'grading_scales';

    protected $fillable = ['name', 'curriculum_version_id'];

    protected function casts(): array
    {
        return [];
    }

    public function versions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GradingScaleVersion::class);
    }

    public function curriculumVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }
}
