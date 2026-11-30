<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Homework extends UlidModel
{
    protected $table = 'homework';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'credits_earned' => 'decimal:1'];
    }
}
