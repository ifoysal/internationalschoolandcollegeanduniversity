<?php

namespace App\Models;

class EmployeeContract extends UlidModel
{
    protected $table = "employee_contracts";

    protected $guarded = [];

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function salaryStructure(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SalaryStructure::class); }
    protected $casts = ["starts_on" => "date", "ends_on" => "date"];
}
