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
}