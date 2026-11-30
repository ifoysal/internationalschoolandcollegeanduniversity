<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'license_expiry_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function displayName(): string
    {
        return $this->user?->profile?->full_name_en ?? $this->name;
    }
}
