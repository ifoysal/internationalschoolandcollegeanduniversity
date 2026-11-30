<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends UlidModel
{
    protected $table = 'leave_applications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
