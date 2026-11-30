<?php

namespace App\Models;

class EnrollmentStatusHistory extends UlidModel
{
    protected $table = 'enrollment_status_histories';

    protected $fillable = ['enrollment_id', 'from_status', 'to_status', 'reason', 'actor_id', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }
}
