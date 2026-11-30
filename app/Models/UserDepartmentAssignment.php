<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDepartmentAssignment extends UlidModel
{
    public const LEVEL_MEMBER = 'member';
    public const LEVEL_MANAGER = 'manager';
    public const LEVEL_ADMIN = 'admin';

    protected $fillable = [
        'user_id', 'department_id', 'access_level', 'starts_on', 'ends_on',
    ];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isActive(): bool
    {
        $today = now()->toDateString();

        return ($this->starts_on === null || $this->starts_on->toDateString() <= $today)
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $today);
    }
}
