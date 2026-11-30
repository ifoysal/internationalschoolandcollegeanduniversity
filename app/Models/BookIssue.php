<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookIssue extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(LibraryMembership::class, 'library_membership_id');
    }

    public function returnRecord(): HasOne
    {
        return $this->hasOne(BookReturn::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'issued' && $this->due_at->isPast();
    }
}
