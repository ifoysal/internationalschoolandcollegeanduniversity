<?php

namespace App\Models;

class Curriculum extends UlidModel
{
    protected $table = 'curricula';

    protected $fillable = ['code', 'name_en', 'name_bn', 'source_url'];

    protected function casts(): array
    {
        return [];
    }
}