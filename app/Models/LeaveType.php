<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends UlidModel
{
    protected $table = 'leave_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean'];
    }

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
}
