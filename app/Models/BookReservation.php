<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookReservation extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'requested_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(LibraryMembership::class, 'library_membership_id');
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }
}
