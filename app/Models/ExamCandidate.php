<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamCandidate extends UlidModel
{
    protected $table = 'exam_candidates';

    protected $guarded = [];

    public function exam(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'enrollment_id');
    }

    public function results(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentExamResult::class, 'candidate_id');
    }
}
