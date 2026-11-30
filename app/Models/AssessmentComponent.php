<?php

namespace App\Models;

class AssessmentComponent extends UlidModel
{
    protected $table = 'assessment_components';

    protected $fillable = ['scheme_id', 'name', 'type', 'max_marks', 'pass_marks', 'weight'];

    protected function casts(): array
    {
        return ['max_marks' => 'decimal:2', 'pass_marks' => 'decimal:2', 'weight' => 'decimal:2'];
    }

    public function scheme(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AssessmentScheme::class, "scheme_id");
    }
}
