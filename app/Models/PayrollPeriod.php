<?php

namespace App\Models;

class PayrollPeriod extends UlidModel
{
    protected $table = "payroll_periods";

    protected $guarded = [];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    public function runs(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PayrollRun::class, 'period_id'); }
}
