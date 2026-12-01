<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramGroup extends UlidModel
{
    protected $table = 'groups';

    protected $fillable = ['program_id', 'name'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function combinations(): HasMany
    {
        return $this->hasMany(SubjectCombination::class, 'group_id');
    }
}
