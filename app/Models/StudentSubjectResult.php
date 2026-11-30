<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSubjectResult extends UlidModel
{
    protected $table = 'student_subject_results';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['total_marks' => 'decimal:2', 'grade_point' => 'decimal:2', 'credits_earned' => 'decimal:1', 'is_pass' => 'boolean'];
    }
}
