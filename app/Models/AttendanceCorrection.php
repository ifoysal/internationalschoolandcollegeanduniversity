<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends UlidModel
{
    protected $table = 'attendance_corrections';

    protected $guarded = [];


    public function attendance(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentAttendance::class, "attendance_id"); }
    public function requestedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "requested_by"); }
    public function approvals(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(AttendanceCorrectionApproval::class, "correction_id"); }
}
