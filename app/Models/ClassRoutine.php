<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRoutine extends UlidModel
{
    protected $table = 'class_routines';

    protected $guarded = [];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Section::class); }
    public function periods(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(RoutinePeriod::class, "routine_id"); }
}
