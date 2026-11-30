<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultPublication extends UlidModel
{
    protected $table = 'result_publications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'published_at' => 'datetime', 'credits_earned' => 'decimal:1'];
    }
}
