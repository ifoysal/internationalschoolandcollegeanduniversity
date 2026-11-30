<?php

namespace App\Models;

class EmployeeSalaryAssignment extends UlidModel
{
    protected $table = "employee_salary_assignments";

    protected $guarded = [];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'base_poisha' => 'integer',
    ];

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function structure(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(SalaryStructure::class, "structure_id"); }
}
