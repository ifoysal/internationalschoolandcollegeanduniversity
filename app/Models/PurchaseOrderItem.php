<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'qty' => 'float',
        'received_qty' => 'float',
        'unit_poisha' => 'integer',
        'total_poisha' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
