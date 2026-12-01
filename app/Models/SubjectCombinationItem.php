<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectCombinationItem extends UlidModel
{
    protected $table = 'subject_combination_items';

    protected $fillable = ['combination_id', 'subject_id'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
