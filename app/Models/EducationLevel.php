<?php

namespace App\Models;

class EducationLevel extends UlidModel
{
    protected $table = 'education_levels';

    protected $fillable = ['code', 'name_en', 'name_bn', 'category'];

    protected function casts(): array
    {
        return [];
    }
}