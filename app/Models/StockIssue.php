<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockIssue extends UlidModel
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'qty' => 'float',
        'returned_qty' => 'float',
        'issued_on' => 'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(StockReturn::class);
    }
}
