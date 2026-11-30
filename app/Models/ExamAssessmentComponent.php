<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAssessmentComponent extends UlidModel
{
    protected $table = 'exam_assessment_components';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['max_marks' => 'decimal:2', 'pass_marks' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
