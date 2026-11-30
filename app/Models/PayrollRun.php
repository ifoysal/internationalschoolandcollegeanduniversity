<?php

namespace App\Models;

class PayrollRun extends UlidModel
{
    protected $table = "payroll_runs";

    protected $guarded = [];


    public function period(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(PayrollPeriod::class, "period_id"); }
    public function campus(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Campus::class); }
    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PayrollItem::class, "run_id"); }
}
