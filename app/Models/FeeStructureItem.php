<?php

namespace App\Models;

class FeeStructureItem extends UlidModel
{
    protected $table = "fee_structure_items";

    protected $guarded = [];


    public function structure(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeStructure::class, "structure_id"); }
    public function feeType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeType::class); }
}
