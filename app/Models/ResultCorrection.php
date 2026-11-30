<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultCorrection extends UlidModel
{
    protected $table = 'result_corrections';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['credits_earned' => 'decimal:1'];
    }
}
