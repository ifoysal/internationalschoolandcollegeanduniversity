<?php

namespace App\Models;

class AcademicTerm extends UlidModel
{
    protected $table = 'academic_terms';

    protected $fillable = ['academic_year_id', 'name', 'kind', 'starts_on', 'ends_on', 'sequence'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'sequence' => 'integer'];
    }
}