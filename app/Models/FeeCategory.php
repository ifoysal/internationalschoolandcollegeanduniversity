<?php

namespace App\Models;

class FeeCategory extends UlidModel
{
    protected $table = "fee_categories";

    protected $guarded = [];


    public function types(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(FeeType::class, "category_id"); }
}
