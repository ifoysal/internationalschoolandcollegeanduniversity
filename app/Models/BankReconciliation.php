<?php

namespace App\Models;

class BankReconciliation extends UlidModel
{
    protected $table = "bank_reconciliations";

    protected $guarded = [];

    public function bankAccount(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(BankAccount::class); }
    protected $casts = ["reconciled_on" => "date", "statement_balance_poisha" => "integer", "book_balance_poisha" => "integer"];
}
