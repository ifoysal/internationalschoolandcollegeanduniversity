<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkSubmission extends UlidModel
{
    protected $table = 'mark_submissions';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'credits_earned' => 'decimal:1'];
    }
}
