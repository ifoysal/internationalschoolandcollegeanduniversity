<?php

namespace App\Models;

class Refund extends UlidModel
{
    protected $table = "refunds";

    protected $guarded = [];

    public function payment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Payment::class); }
    public function requester(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "requested_by"); }
    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "approved_by"); }
    protected $casts = ["amount_poisha" => "integer"];
}
