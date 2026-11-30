<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportStop extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(TransportRoute::class, 'transport_route_stops', 'transport_stop_id', 'transport_route_id')
            ->withPivot(['id', 'sequence', 'pickup_time', 'drop_time']);
    }
}
