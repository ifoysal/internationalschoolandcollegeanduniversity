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
}