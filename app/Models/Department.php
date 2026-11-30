<?php

namespace App\Models;

class Department extends UlidModel
{
    protected $table = 'departments';

    protected $fillable = ['faculty_id', 'campus_id', 'code', 'name_en', 'name_bn', 'head_employee_id'];

    protected function casts(): array
    {
        return [];
    }
}