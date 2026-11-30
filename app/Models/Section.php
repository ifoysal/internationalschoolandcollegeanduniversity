<?php

namespace App\Models;

class Section extends UlidModel
{
    protected $table = 'sections';

    protected $fillable = ['class_id', 'academic_year_id', 'name', 'shift_id', 'room_id', 'capacity', 'status'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }
}