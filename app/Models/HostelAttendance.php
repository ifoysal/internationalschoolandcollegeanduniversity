<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelAttendance extends UlidModel
{
    protected $table = 'hostel_attendance';

    protected $guarded = [];

    protected $casts = ['att_date' => 'date'];

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(HostelAllocation::class, 'hostel_allocation_id');
    }
}
