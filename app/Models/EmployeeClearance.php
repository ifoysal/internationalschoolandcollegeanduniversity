<?php

namespace App\Models;

class EmployeeClearance extends UlidModel
{
    protected $table = "employee_clearances";

    protected $guarded = [];

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function clearedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "cleared_by"); }
}
