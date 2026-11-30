<?php

namespace App\Models;

class StudentIdentifier extends UlidModel
{
    protected $table = 'student_identifiers';

    protected $fillable = ['student_id', 'type', 'value', 'student_id'];
}
