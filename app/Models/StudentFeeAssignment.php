<?php

namespace App\Models;

class StudentFeeAssignment extends UlidModel
{
    protected $table = "student_fee_assignments";

    protected $guarded = [];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];


    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function structure(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeStructure::class); }
}
