<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'publication_year' => 'integer',
        'pages' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(LibraryBranch::class, 'library_branch_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'category_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(BookPublisher::class, 'publisher_id');
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(CmsMedia::class, 'cover_image_id');
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(BookAuthor::class, 'book_author', 'book_id', 'book_author_id');
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }
}
