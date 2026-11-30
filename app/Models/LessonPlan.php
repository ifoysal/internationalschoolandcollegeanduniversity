<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonPlan extends UlidModel
{
    protected $table = 'lesson_plans';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
