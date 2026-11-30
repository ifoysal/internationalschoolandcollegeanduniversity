<?php

namespace App\Models;

class AdmissionMeritList extends UlidModel
{
    protected $table = 'admission_merit_lists';

    protected $fillable = ['session_id', 'circular_id', 'name', 'status'];
}
