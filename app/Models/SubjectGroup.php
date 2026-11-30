<?php

namespace App\Models;

class SubjectGroup extends UlidModel
{
    protected $table = 'subject_groups';

    protected $fillable = ['name_en', 'name_bn'];

    protected function casts(): array
    {
        return [];
    }
}