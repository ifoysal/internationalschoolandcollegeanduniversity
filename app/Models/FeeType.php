<?php

namespace App\Models;

class FeeType extends UlidModel
{
    protected $table = "fee_types";

    protected $guarded = [];


    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeCategory::class, "category_id"); }
    public function structureItems(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(FeeStructureItem::class); }
}
