<?php

namespace App\Models;

class Shift extends UlidModel
{
    protected $table = 'shifts';

    protected $fillable = ['campus_id', 'name', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [];
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}