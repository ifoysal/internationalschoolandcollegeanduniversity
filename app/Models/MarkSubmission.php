<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkSubmission extends UlidModel
{
    protected $table = 'mark_submissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function examSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamSubject::class); }
    public function submittedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "submitted_by"); }
}
