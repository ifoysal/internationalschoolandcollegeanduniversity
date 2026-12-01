<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrollmentPromotion extends UlidModel
{
    protected $table = 'enrollment_promotions';

    protected $fillable = ['from_enrollment_id', 'to_enrollment_id', 'policy_id', 'approved_by'];

    public function fromEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'from_enrollment_id');
    }

    public function toEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'to_enrollment_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PromotionPolicy::class, 'policy_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
