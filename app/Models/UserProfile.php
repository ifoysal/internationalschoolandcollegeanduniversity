<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends UlidModel
{

    protected $fillable = [
        'user_id', 'full_name_en', 'full_name_bn', 'gender',
        'date_of_birth', 'photo_path', 'preferred_locale',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
