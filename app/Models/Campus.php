<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campus extends UlidModel
{
    use SoftDeletes;

    protected $fillable = [
        'institution_id', 'code', 'name_en', 'name_bn', 'type',
        'address', 'phone', 'principal_user_id', 'status',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function principal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'principal_user_id');
    }

    public function buildings(): HasMany
    {
        return $this->hasMany(Building::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(CampusSetting::class);
    }

    public function userAssignments(): HasMany
    {
        return $this->hasMany(UserCampusAssignment::class);
    }
}
