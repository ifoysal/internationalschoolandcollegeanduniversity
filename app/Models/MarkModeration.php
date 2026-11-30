<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkModeration extends UlidModel
{
    protected $table = 'mark_moderations';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['delta' => 'decimal:2', 'credits_earned' => 'decimal:1'];
    }
}
