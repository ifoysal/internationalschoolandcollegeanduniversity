<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notice extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(NoticeRecipient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
