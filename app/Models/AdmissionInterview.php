<?php

namespace App\Models;

class AdmissionInterview extends UlidModel
{
    protected $table = 'admission_interviews';

    protected $fillable = ['application_id', 'panel', 'score', 'notes', 'interviewed_at', 'application_id'];

    protected function casts(): array
    {
        return ['score' => 'decimal:2', 'interviewed_at' => 'datetime'];
    }
}
