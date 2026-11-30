<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAssessmentComponent extends UlidModel
{
    protected $table = 'exam_assessment_components';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['max_marks' => 'decimal:2', 'pass_marks' => 'decimal:2'];
    }

    public function examSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ExamSubject::class); }
    public function component(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AssessmentComponent::class, "component_id"); }
}
