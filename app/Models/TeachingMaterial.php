<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingMaterial extends UlidModel
{
    protected $table = 'teaching_materials';

    protected $guarded = [];


    public function assignment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(TeacherAssignment::class, "assignment_id"); }
}
