<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSubject extends UlidModel
{
    protected $table = 'exam_subjects';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['scheduled_at' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
