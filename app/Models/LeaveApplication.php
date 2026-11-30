<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends UlidModel
{
    protected $table = 'leave_applications';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date'];
    }

    public function leaveType(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function employee(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function applicant(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "applicant_user_id"); }
    public function approvals(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(LeaveApproval::class, "application_id"); }
}
