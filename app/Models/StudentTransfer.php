<?php

namespace App\Models;

class StudentTransfer extends UlidModel
{
    protected $table = 'student_transfers';

    protected $fillable = ['student_id', 'from_enrollment_id', 'to_campus_id', 'to_program_id', 'status', 'requested_by', 'approved_by'];

    public function student(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fromEnrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'from_enrollment_id');
    }

    public function toCampus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Campus::class, 'to_campus_id');
    }

    public function toProgram(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Program::class, 'to_program_id');
    }
}
