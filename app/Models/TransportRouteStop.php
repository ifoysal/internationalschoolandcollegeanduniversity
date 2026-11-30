<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportRouteStop extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'pickup_time' => 'datetime:H:i',
        'drop_time' => 'datetime:H:i',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(TransportStop::class, 'transport_stop_id');
    }
}
