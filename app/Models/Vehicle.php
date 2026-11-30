<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'capacity' => 'integer',
        'insurance_expiry_on' => 'date',
        'fitness_expiry_on' => 'date',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}
