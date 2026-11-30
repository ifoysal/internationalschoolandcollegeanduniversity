<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkEntry extends UlidModel
{
    protected $table = 'mark_entries';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
