<?php

namespace App\Models;

class CurriculumVersion extends UlidModel
{
    protected $table = 'curriculum_versions';

    protected $fillable = ['curriculum_id', 'version', 'effective_from', 'effective_to', 'status'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function curriculum(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }
}