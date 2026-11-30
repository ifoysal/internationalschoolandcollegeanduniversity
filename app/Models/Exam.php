<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends UlidModel
{
    use SoftDeletes;

    protected $table = 'exams';

    protected $guarded = [];


    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExaminationSession::class, "session_id"); }
    public function examType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamType::class); }
    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Program::class); }
    public function class(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SchoolClass::class, "class_id"); }
    public function scheme(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AssessmentScheme::class, "scheme_id"); }
    public function gradingScaleVersion(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(GradingScaleVersion::class); }
    public function subjects(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ExamSubject::class); }
    public function candidates(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ExamCandidate::class); }
}
