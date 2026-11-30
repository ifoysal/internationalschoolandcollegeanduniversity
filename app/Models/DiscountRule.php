<?php

namespace App\Models;

class DiscountRule extends UlidModel
{
    protected $table = "discount_rules";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    protected $casts = ["percent_bp" => "integer", "amount_poisha" => "integer", "is_active" => "boolean"];
}
