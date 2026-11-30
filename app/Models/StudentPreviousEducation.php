<?php

namespace App\Models;

class StudentPreviousEducation extends UlidModel
{
    protected $table = 'student_previous_education';

    protected $fillable = ['student_id', 'institution_name', 'level', 'result', 'year', 'student_id'];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }
}
