<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SemesterResult extends UlidModel
{
    protected $table = 'semester_results';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['gpa' => 'decimal:2', 'cgpa' => 'decimal:2', 'credits_earned' => 'decimal:2'];
    }

    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function term(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AcademicTerm::class, "term_id"); }
}
