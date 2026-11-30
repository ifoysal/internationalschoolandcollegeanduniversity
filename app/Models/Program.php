<?php

namespace App\Models;

class Program extends UlidModel
{
    protected $table = 'programs';

    protected $fillable = ['campus_id', 'department_id', 'education_level_id', 'curriculum_version_id', 'code', 'name_en', 'name_bn', 'duration_terms', 'total_credits', 'status'];

    protected function casts(): array
    {
        return ['duration_terms' => 'integer', 'total_credits' => 'integer'];
    }
}