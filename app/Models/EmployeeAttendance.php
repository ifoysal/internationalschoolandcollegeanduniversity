<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeAttendance extends UlidModel
{
    protected $table = 'employee_attendance';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
