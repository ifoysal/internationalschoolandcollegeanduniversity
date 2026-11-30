<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryFine extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'amount_poisha' => 'integer',
        'resolved_at' => 'datetime',
    ];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(LibraryMembership::class, 'library_membership_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(BookIssue::class, 'book_issue_id');
    }
}
