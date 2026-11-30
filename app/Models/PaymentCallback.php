<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentCallback extends UlidModel
{
    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'signature_ok' => 'boolean',
        'processed' => 'boolean',
        'received_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }
}
