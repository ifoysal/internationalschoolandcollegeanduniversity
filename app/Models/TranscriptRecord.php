<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranscriptRecord extends UlidModel
{
    protected $table = 'transcript_records';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'credits_earned' => 'decimal:1'];
    }
}
