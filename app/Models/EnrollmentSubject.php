<?php

namespace App\Models;

class EnrollmentSubject extends UlidModel
{
    protected $table = 'enrollment_subjects';

    protected $fillable = ['enrollment_id', 'subject_id', 'is_optional'];

    protected function casts(): array
    {
        return ['is_optional' => 'boolean'];
    }
}
