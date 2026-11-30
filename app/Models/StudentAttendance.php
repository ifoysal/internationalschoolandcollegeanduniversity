<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAttendance extends UlidModel
{
    protected $table = 'student_attendance';

    protected $guarded = [];


    public function session(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(AttendanceSession::class, "session_id"); }
    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class, "enrollment_id"); }
}
