<?php

namespace App\Models;

class EnrollmentPromotion extends UlidModel
{
    protected $table = 'enrollment_promotions';

    protected $fillable = ['from_enrollment_id', 'to_enrollment_id', 'policy_id', 'approved_by', 'from_enrollment_id'];
}
