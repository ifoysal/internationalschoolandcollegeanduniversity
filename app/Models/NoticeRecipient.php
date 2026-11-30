<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoticeRecipient extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['read_at' => 'datetime'];

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
