<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelAllocation extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'allocated_on' => 'date',
        'ends_on' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(HostelBed::class, 'hostel_bed_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(HostelAttendance::class, 'hostel_allocation_id');
    }

    public function getHostelAttribute(): ?Hostel
    {
        return $this->bed?->room?->building?->hostel;
    }

    public function getRoomAttribute(): ?HostelRoom
    {
        return $this->bed?->room;
    }
}
