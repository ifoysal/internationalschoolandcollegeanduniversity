<?php

namespace App\Models;

class AdmissionTestResult extends UlidModel
{
    protected $table = 'admission_test_results';

    protected $fillable = ['schedule_id', 'application_id', 'marks', 'result'];

    protected function casts(): array
    {
        return ['marks' => 'decimal:2'];
    }
}
