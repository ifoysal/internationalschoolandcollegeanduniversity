<?php

namespace App\Models;

class BankAccount extends UlidModel
{
    protected $table = "bank_accounts";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(ChartOfAccount::class, "account_id"); }
    public function transactions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(BankTransaction::class); }
    public function reconciliations(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(BankReconciliation::class); }
}
