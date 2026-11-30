<?php

namespace App\Models;

class EmployeeLeaveBalance extends UlidModel
{
    protected $table = "employee_leave_balances";

    protected $guarded = [];

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Employee::class); }
    public function leaveType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(LeaveType::class); }
}
