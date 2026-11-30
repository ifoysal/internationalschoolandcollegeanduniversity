<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Apply a signed quantity change to an item's stock and record a movement.
     * Positive qty = stock in, negative = stock out.
     */
    public static function move(
        InventoryItem $item,
        float $qty,
        string $type, // in, out, adjustment
        ?string $campusId = null,
        ?string $location = null,
        ?string $refType = null,
        ?string $refId = null,
        ?string $note = null,
        ?string $userId = null,
    ): StockMovement {
        return DB::transaction(function () use ($item, $qty, $type, $campusId, $location, $refType, $refId, $note, $userId) {
            $stock = InventoryStock::firstOrCreate(
                [
                    'inventory_item_id' => $item->id,
                    'campus_id' => $campusId,
                    'location' => $location,
                ],
                ['qty_on_hand' => 0]
            );

            $stock->qty_on_hand = round(((float) $stock->qty_on_hand) + $qty, 2);
            $stock->save();

            return StockMovement::create([
                'inventory_item_id' => $item->id,
                'campus_id' => $campusId,
                'type' => $type,
                'qty' => $qty,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'note' => $note,
                'created_by' => $userId,
            ]);
        });
    }

    public static function totalOnHand(InventoryItem $item): float
    {
        return round((float) $item->stocks()->sum('qty_on_hand'), 2);
    }
}
