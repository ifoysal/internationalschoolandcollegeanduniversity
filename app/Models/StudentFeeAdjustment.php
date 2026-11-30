<?php

namespace App\Models;

class StudentFeeAdjustment extends UlidModel
{
    protected $table = "student_fee_adjustments";

    protected $guarded = [];


    public function enrollment(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(StudentEnrollment::class); }
    public function feeType(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(FeeType::class); }
    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class, "approved_by"); }
}
