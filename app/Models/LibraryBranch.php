<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LibraryBranch extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'is_main' => 'boolean',
        'fine_per_day_poisha' => 'integer',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(LibraryMembership::class);
    }
}
