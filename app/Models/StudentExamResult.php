<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentExamResult extends UlidModel
{
    protected $table = 'student_exam_results';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['total_marks' => 'decimal:2', 'gpa' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
