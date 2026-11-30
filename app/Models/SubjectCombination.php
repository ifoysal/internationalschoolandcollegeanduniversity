<?php

namespace App\Models;

class SubjectCombination extends UlidModel
{
    protected $table = 'subject_combinations';

    protected $fillable = ['group_id', 'name'];

    protected function casts(): array
    {
        return [];
    }
}