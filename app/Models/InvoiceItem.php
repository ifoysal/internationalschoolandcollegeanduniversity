<?php

namespace App\Models;

class InvoiceItem extends UlidModel
{
    protected $table = "invoice_items";

    protected $guarded = [];


    public function invoice(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Invoice::class); }
    public function feeType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeType::class); }
}
