<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campus extends UlidModel
{
    use SoftDeletes;
    use \App\Models\Concerns\HasSlug;

    protected $fillable = [
        'institution_id', 'code', 'slug', 'name_en', 'name_bn', 'type',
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
    public function faculties(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }
}
