<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookEndpoint extends UlidModel
{
    protected $guarded = [];

    protected $casts = ['events' => 'array', 'is_active' => 'boolean', 'secret' => 'encrypted'];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function events_log(): HasMany
    {
        return $this->hasMany(WebhookEvent::class);
    }
}
