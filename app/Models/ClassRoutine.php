<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassRoutine extends UlidModel
{
    protected $table = 'class_routines';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
