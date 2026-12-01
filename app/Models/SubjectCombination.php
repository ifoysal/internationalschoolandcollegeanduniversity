<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubjectCombination extends UlidModel
{
    protected $table = 'subject_combinations';

    protected $fillable = ['group_id', 'name'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ProgramGroup::class, 'group_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubjectCombinationItem::class, 'combination_id');
    }
}
