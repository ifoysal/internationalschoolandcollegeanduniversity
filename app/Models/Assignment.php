<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends UlidModel
{
    use SoftDeletes;

    protected $table = 'assignments';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'max_marks' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
