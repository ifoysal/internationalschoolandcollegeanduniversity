<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends UlidModel
{
    protected $guarded = [];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(MessageThread::class, 'message_thread_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
