<?php

namespace App\Models;

class Payment extends UlidModel
{
    protected $table = "payments";

    protected $guarded = [];

    protected $casts = [
        'received_at' => 'datetime',
    ];


    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function method(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(PaymentMethod::class); }
    public function allocations(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PaymentAllocation::class); }
}
