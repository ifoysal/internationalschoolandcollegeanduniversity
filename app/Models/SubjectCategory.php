<?php

namespace App\Models;

class SubjectCategory extends UlidModel
{
    protected $table = 'subject_categories';

    protected $fillable = ['name_en', 'name_bn'];

    protected function casts(): array
    {
        return [];
    }
}