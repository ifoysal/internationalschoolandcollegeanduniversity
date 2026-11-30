<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApproval extends UlidModel
{
    protected $table = 'leave_approvals';

    protected $guarded = [];


    public function application(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(LeaveApplication::class, "application_id"); }
    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "approver_user_id"); }
}
