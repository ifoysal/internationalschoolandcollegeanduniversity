<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransportRoute extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'distance_km' => 'float',
        'monthly_fee_poisha' => 'integer',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function stops(): BelongsToMany
    {
        return $this->belongsToMany(TransportStop::class, 'transport_route_stops', 'transport_route_id', 'transport_stop_id')
            ->withPivot(['id', 'sequence', 'pickup_time', 'drop_time'])
            ->orderByPivot('sequence');
    }

    public function routeStops(): HasMany
    {
        return $this->hasMany(TransportRouteStop::class)->orderBy('sequence');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentTransportAllocation::class);
    }
}
