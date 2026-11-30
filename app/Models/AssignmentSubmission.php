<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends UlidModel
{
    protected $table = 'assignment_submissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'marks' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
