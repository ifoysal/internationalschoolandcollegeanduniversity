<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamCandidate extends UlidModel
{
    protected $table = 'exam_candidates';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
