<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageThread extends UlidModel
{
    protected $guarded = [];

    public function participants(): HasMany
    {
        return $this->hasMany(MessageParticipant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'message_thread_id')->orderBy('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
