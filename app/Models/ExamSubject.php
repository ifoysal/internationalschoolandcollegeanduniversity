<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSubject extends UlidModel
{
    protected $table = 'exam_subjects';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['scheduled_at' => 'date'];
    }

    public function exam(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Exam::class); }
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Subject::class); }
    public function room(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Room::class); }
    public function components(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ExamAssessmentComponent::class); }
}
