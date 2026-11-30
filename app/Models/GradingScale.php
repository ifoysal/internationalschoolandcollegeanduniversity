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
}