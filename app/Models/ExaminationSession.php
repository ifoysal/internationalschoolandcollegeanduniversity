<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExaminationSession extends UlidModel
{
    use SoftDeletes;

    protected $table = 'examination_sessions';

    protected $guarded = [];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function academicYear(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicYear::class); }
    public function term(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicTerm::class, "term_id"); }
    public function exams(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Exam::class, "session_id"); }
}
