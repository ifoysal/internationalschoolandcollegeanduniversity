<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsTemplate extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
