<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'min_stock' => 'float',
        'unit_cost_poisha' => 'integer',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(StockIssue::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function totalOnHand()
    {
        return (float) $this->stocks()->sum('qty_on_hand');
    }
}
