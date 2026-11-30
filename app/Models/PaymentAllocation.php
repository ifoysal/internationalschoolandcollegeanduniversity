<?php

namespace App\Models;

class PaymentAllocation extends UlidModel
{
    protected $table = "payment_allocations";

    protected $guarded = [];


    public function payment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Payment::class); }
    public function invoice(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Invoice::class); }
}
