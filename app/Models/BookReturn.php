<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReturn extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'returned_at' => 'datetime',
        'fine_poisha' => 'integer',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(BookIssue::class, 'book_issue_id');
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(LibraryMembership::class, 'library_membership_id');
    }
}
