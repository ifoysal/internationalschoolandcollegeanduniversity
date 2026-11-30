<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends UlidModel
{
    protected $table = 'employees';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
