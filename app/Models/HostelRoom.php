<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelRoom extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['capacity' => 'integer'];

    public function building(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function beds(): HasMany
    {
        return $this->hasMany(HostelBed::class);
    }
}
