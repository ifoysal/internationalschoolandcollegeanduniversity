<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAttendance extends UlidModel
{
    protected $table = 'student_attendance';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
