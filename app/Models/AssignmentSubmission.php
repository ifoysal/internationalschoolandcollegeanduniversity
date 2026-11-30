<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends UlidModel
{
    protected $table = 'assignment_submissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'marks' => 'decimal:2'];
    }

    public function assignment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Assignment::class); }
    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
}
