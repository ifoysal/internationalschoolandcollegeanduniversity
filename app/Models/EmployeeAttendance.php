<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeAttendance extends UlidModel
{
    protected $table = 'employee_attendance';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
}
