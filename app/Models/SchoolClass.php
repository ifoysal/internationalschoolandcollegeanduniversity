<?php

namespace App\Models;

class SchoolClass extends UlidModel
{
    protected $table = 'classes';

    protected $fillable = ['campus_id', 'program_id', 'education_level_id', 'name_en', 'name_bn', 'sequence'];

    protected function casts(): array
    {
        return ['sequence' => 'integer'];
    }
    public function program(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function sections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function educationLevel(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }
}
