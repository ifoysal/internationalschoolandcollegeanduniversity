<?php

namespace App\Models;

class ChartOfAccount extends UlidModel
{
    protected $table = "chart_of_accounts";

    protected $guarded = [];


    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ChartOfAccount::class, "parent_id"); }
    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ChartOfAccount::class, "parent_id"); }
}
