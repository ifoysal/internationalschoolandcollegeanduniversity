<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookPublisher extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'publisher_id');
    }
}
