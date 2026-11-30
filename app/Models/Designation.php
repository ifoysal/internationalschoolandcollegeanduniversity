<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Designation extends UlidModel
{
    use SoftDeletes;

    protected $table = 'designations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
