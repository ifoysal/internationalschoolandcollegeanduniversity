<?php

namespace App\Models;

class BankTransaction extends UlidModel
{
    protected $table = "bank_transactions";

    protected $guarded = [];

    public function bankAccount(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(BankAccount::class); }
    protected $casts = ["txn_date" => "date", "debit_poisha" => "integer", "credit_poisha" => "integer", "balance_poisha" => "integer"];
}
