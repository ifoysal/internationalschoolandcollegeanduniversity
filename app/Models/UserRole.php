<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRole extends UlidModel
{

    protected $fillable = [
        'user_id', 'role_id', 'campus_id', 'department_id', 'starts_on', 'ends_on',
    ];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function isActive(): bool
    {
        $today = now()->toDateString();

        return ($this->starts_on === null || $this->starts_on->toDateString() <= $today)
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $today);
    }
}
