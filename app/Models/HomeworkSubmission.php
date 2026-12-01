<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkSubmission extends UlidModel
{
    protected $table = 'homework_submissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'marks' => 'decimal:2'];
    }

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class);
    }
}
