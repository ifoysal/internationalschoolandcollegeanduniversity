<?php

namespace App\Models;

class GraduationPolicy extends UlidModel
{
    protected $table = 'graduation_policies';

    protected $fillable = ['program_id', 'name', 'effective_from', 'min_cgpa', 'min_credits'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'min_cgpa' => 'decimal:2', 'min_credits' => 'integer'];
    }
}