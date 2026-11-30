<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceCorrectionApproval extends UlidModel
{
    protected $table = 'attendance_correction_approvals';

    protected $guarded = [];


    public function correction(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AttendanceCorrection::class, "correction_id"); }
    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "approved_by"); }
}
