<?php

namespace App\Models;

class IncomeRecord extends UlidModel
{
    protected $table = "income_records";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ChartOfAccount::class, "account_id"); }
}
