<?php

namespace App\Models;

class BackgroundJobLog extends UlidModel
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
