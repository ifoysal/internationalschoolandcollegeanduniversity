<?php

namespace App\Models;

class AdmissionReview extends UlidModel
{
    protected $table = 'admission_reviews';

    protected $fillable = ['application_id', 'reviewer_id', 'decision', 'note', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
