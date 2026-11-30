<?php

namespace App\Models;

class SalaryPayment extends UlidModel
{
    protected $table = "salary_payments";

    protected $guarded = [];

    public function payrollItem(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(PayrollItem::class, 'payroll_item_id'); }
    public function method(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(PaymentMethod::class, 'method_id'); }

}
