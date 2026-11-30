<?php

namespace App\Models;

class Scholarship extends UlidModel
{
    protected $table = "scholarships";

    protected $guarded = [];

    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function feeType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeType::class); }
    public function applications(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(ScholarshipApplication::class); }
    protected $casts = ["percent_bp" => "integer", "amount_poisha" => "integer"];
}
