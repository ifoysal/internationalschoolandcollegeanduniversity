<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends UlidModel
{
    use SoftDeletes;

    protected $fillable = [
        'name_en', 'name_bn', 'eiin', 'registration_no', 'logo_path', 'status'];

    /**
     * Institution id for the current actor. Falls back to the first
     * institution row for unauthenticated contexts (seeders, jobs).
     */
    public static function currentId(): ?string
    {
        return auth()->user()?->institution_id ?? static::query()->value('id');
    }

    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(InstitutionSetting::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }
}
