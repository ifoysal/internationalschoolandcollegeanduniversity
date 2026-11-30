<?php

namespace App\Models;

class SchoolClass extends UlidModel
{
    protected $table = 'classes';

    protected $fillable = ['campus_id', 'program_id', 'education_level_id', 'name_en', 'name_bn', 'sequence'];

    protected function casts(): array
    {
        return ['sequence' => 'integer'];
    }
}