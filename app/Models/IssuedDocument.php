<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssuedDocument extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
        'payload' => 'array',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'document_template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
