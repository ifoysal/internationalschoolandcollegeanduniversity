<?php

namespace App\Models;

class StudentAddress extends UlidModel
{
    protected $table = 'student_addresses';

    protected $fillable = ['student_id', 'type', 'division_id', 'district_id', 'upazila_id', 'line', 'student_id'];
}
