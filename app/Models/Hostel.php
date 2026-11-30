<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hostel extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function buildings(): HasMany
    {
        return $this->hasMany(HostelBuilding::class);
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(HostelVisitor::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(HostelComplaint::class);
    }
}
