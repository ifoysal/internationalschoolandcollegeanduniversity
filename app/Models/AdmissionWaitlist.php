<?php

namespace App\Models;

class AdmissionWaitlist extends UlidModel
{
    protected $table = 'admission_waitlists';

    protected $fillable = ['application_id', 'position', 'status'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }
}
