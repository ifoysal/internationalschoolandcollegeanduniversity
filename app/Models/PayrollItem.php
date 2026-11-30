<?php

namespace App\Models;

class PayrollItem extends UlidModel
{
    protected $table = "payroll_items";

    protected $guarded = [];


    public function run(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(PayrollRun::class, "run_id"); }
    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function components(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PayrollItemComponent::class); }
    public function salaryPayments(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(SalaryPayment::class, 'payroll_item_id'); }
}
