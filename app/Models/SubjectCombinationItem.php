<?php

namespace App\Models;

class SubjectCombinationItem extends UlidModel
{
    protected $table = 'subject_combination_items';

    protected $fillable = ['combination_id', 'subject_id'];

    protected function casts(): array
    {
        return [];
    }
}