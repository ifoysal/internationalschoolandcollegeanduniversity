<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkEntry extends UlidModel
{
    protected $table = 'mark_entries';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2'];
    }

    public function candidate(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamCandidate::class, "candidate_id"); }
    public function examSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamSubject::class); }
    public function component(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AssessmentComponent::class, "component_id"); }
    public function enteredBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "entered_by"); }
}
