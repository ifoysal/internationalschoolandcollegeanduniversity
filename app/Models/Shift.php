<?php

namespace App\Models;

class Shift extends UlidModel
{
    protected $table = 'shifts';

    protected $fillable = ['campus_id', 'name', 'starts_at', 'ends_at'];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}