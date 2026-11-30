<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultCorrection extends UlidModel
{
    protected $table = 'result_corrections';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }


    public function exam(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Exam::class); }
    public function studentExamResult(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentExamResult::class); }
    public function requestedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "requested_by"); }
}
