<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCampusAssignment extends UlidModel
{

    public const LEVEL_MEMBER = 'member';
    public const LEVEL_MANAGER = 'manager';
    public const LEVEL_ADMIN = 'admin';

    protected $fillable = ['user_id', 'campus_id', 'access_level'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}
