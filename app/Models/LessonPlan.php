<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonPlan extends UlidModel
{
    protected $table = 'lesson_plans';

    protected $guarded = [];


    public function assignment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(TeacherAssignment::class, "assignment_id"); }
}
