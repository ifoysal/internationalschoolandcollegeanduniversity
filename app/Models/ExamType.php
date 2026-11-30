<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamType extends UlidModel
{
    protected $table = 'exam_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
