<?php

namespace App\Models;

class AcademicYear extends UlidModel
{
    protected $table = 'academic_years';

    protected $fillable = ['institution_id', 'name', 'starts_on', 'ends_on', 'status'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}