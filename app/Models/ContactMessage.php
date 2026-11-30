<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends UlidModel
{
    protected $fillable = [
        'institution_id', 'name', 'email', 'phone', 'subject', 'message', 'status',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
