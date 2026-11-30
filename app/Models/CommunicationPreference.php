<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationPreference extends UlidModel
{
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
