<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends UlidModel
{
    protected $table = 'attendance_sessions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['session_date' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
