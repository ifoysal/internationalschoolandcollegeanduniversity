<?php

namespace App\Models;

class AdmissionOffer extends UlidModel
{
    protected $table = 'admission_offers';

    protected $fillable = ['application_id', 'status', 'expires_at', 'responded_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'responded_at' => 'datetime'];
    }
}
