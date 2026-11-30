<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceImportLog extends UlidModel
{
    protected $table = 'attendance_import_logs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
