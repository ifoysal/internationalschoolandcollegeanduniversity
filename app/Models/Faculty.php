<?php

namespace App\Models;

class Faculty extends UlidModel
{
    protected $table = 'faculties';

    protected $fillable = ['campus_id', 'code', 'name_en', 'name_bn'];

    protected function casts(): array
    {
        return [];
    }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Department::class);
    }
}
