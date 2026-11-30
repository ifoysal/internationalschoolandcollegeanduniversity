<?php

namespace App\Models;

class CashAccount extends UlidModel
{
    protected $table = "cash_accounts";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ChartOfAccount::class, "account_id"); }
}
