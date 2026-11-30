<?php

namespace App\Models;

class PayrollItemComponent extends UlidModel
{
    protected $table = "payroll_item_components";

    protected $guarded = [];

    public function component(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SalaryComponent::class, 'component_id'); }

}
