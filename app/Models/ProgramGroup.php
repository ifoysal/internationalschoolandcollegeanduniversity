<?php

namespace App\Models;

class ProgramGroup extends UlidModel
{
    protected $table = 'groups';

    protected $fillable = ['program_id', 'name'];

    protected function casts(): array
    {
        return [];
    }
}