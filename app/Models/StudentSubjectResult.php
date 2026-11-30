<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSubjectResult extends UlidModel
{
    protected $table = 'student_subject_results';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['total_marks' => 'decimal:2', 'grade_point' => 'decimal:2', 'is_pass' => 'boolean'];
    }

    public function candidate(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamCandidate::class, "candidate_id"); }
    public function examSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamSubject::class); }
}
