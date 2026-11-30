<?php

namespace App\Models;

class StudentTransfer extends UlidModel
{
    protected $table = 'student_transfers';

    protected $fillable = ['student_id', 'from_enrollment_id', 'to_campus_id', 'to_program_id', 'status', 'requested_by', 'approved_by'];
}
