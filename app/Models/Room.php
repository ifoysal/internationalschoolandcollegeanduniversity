<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends UlidModel
{
    use SoftDeletes;

    protected $fillable = ['building_id', 'floor_no', 'room_no', 'type', 'capacity'];

    protected function casts(): array
    {
        return ['floor_no' => 'integer', 'capacity' => 'integer'];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
}
